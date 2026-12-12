<?php

namespace App\Services\Routing;

use App\Contracts\RiskPredictionServiceInterface;
use App\Contracts\RoutingEngineInterface;
use App\Models\VehicleType;

class RouteRecommendationService
{
    public function __construct(
        private readonly RoutingEngineInterface $routingEngine,
        private readonly ?RiskPredictionServiceInterface $riskService = null
    ) {
    }

    /**
     * Compute alternative routes, estimate fares, attach ML risk scores, and rank by preference.
     *
     * @param  array{lat: float, lng: float, name?: string, address?: string}  $origin
     * @param  array{lat: float, lng: float, name?: string, address?: string}  $destination
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function recommend(array $origin, array $destination, array $options = []): array
    {
        $timeWindow = (string) ($options['time_window'] ?? 'evening');
        $preference = (string) ($options['preference'] ?? 'safest');
        $vehicleType = $this->resolveVehicleType($options['vehicle_type_id'] ?? null);

        $routingResult = $this->routingEngine->alternatives($origin, $destination, $options);
        $candidates = array_map(function (array $route) use ($vehicleType): array {
            $route['estimated_fare'] = $this->estimateFare(
                (float) $route['distance_km'],
                (int) $route['duration_min'],
                $vehicleType
            );

            return $route;
        }, $routingResult['routes']);

        if ($this->riskService !== null) {
            $scored = $this->riskService->scoreRoutes($candidates, [
                'origin' => $origin,
                'destination' => $destination,
                'time_window' => $timeWindow,
                'preference' => $preference,
                'booking_id' => $options['booking_id'] ?? null,
                'user_id' => $options['user_id'] ?? null,
            ]);
            $routes = $scored['routes'];
            $source = $scored['source'];
            $modelVersion = $scored['model_version'];
            $weatherContext = $scored['weather_context'];
            $disclaimer = $scored['disclaimer'];
        } else {
            $routes = $this->attachBaselineRisk($candidates, $timeWindow);
            $source = $routingResult['source'] === 'osrm' ? 'api' : 'fallback';
            $modelVersion = (string) config('phase2.ml_risk.model_version', 'arctic-risk-v1.0-local');
            $weatherContext = [
                'temperature_c' => -7,
                'condition' => 'Light snow & coastal wind',
                'visibility_km' => 6.5,
                'road_surface' => 'Packed winter snow · salted arterials',
            ];
            $disclaimer = (string) config('phase2.ml_risk.disclaimer');
        }

        $ranked = $this->rankByPreference($routes, $preference);

        return [
            'source' => $source,
            'routing_source' => $routingResult['source'],
            'model_version' => $modelVersion,
            'evaluated_at' => now()->format('Y-m-d H:i'),
            'weather_context' => $weatherContext,
            'disclaimer' => $disclaimer,
            'routes' => $ranked,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $routes
     * @return array<int, array<string, mixed>>
     */
    private function attachBaselineRisk(array $routes, string $timeWindow): array
    {
        $timeDelta = match ($timeWindow) {
            'night' => 14,
            'evening' => 6,
            default => 0,
        };

        $profiles = [
            0 => [
                'base' => 16,
                'confidence' => 91,
                'summary' => 'Primary arterial corridor with full street lighting and priority winter plowing.',
                'factors' => ['Salted primary arterials', 'Full LED street lighting', 'Low intersection conflict score'],
            ],
            1 => [
                'base' => 40,
                'confidence' => 86,
                'summary' => 'Direct corridor with shorter travel time and moderate coastal wind exposure.',
                'factors' => ['Shorter distance & ETA', 'Exposed open-road wind gusts', '2 higher-density junctions'],
            ],
            2 => [
                'base' => 62,
                'confidence' => 83,
                'summary' => 'Secondary perimeter bypass with heavier freight traffic and localized black-ice advisories.',
                'factors' => ['Black-ice advisory zone', 'Lower plowing priority', 'Unlit secondary bends'],
            ],
        ];

        return array_map(function (array $route, int $idx) use ($timeDelta, $profiles): array {
            $profile = $profiles[$route['profile_index'] ?? $idx] ?? $profiles[1];
            $risk = min(95, max(8, $profile['base'] + $timeDelta));

            $route['risk_score'] = $risk;
            $route['risk_level'] = $this->riskTier($risk);
            $route['confidence_pct'] = $profile['confidence'];
            $route['summary'] = $profile['summary'];
            $route['factors'] = $profile['factors'];
            $route['risk_breakdown'] = [
                'road_surface' => min(96, max(8, $risk + 4)),
                'lighting_visibility' => min(96, max(6, $risk + ($timeDelta >= 14 ? 10 : -3))),
                'traffic_conflicts' => min(96, max(10, $risk - 3)),
                'historical_incidents' => min(96, max(8, $risk + 2)),
            ];

            $route['segments'] = array_map(function (array $seg, int $sIdx) use ($risk): array {
                $segScore = min(96, max(8, $risk + ($sIdx === 1 ? 7 : ($sIdx === 0 ? -4 : -1))));
                $seg['risk_score'] = $segScore;
                $seg['note'] = $segScore < 25
                    ? 'Well-maintained winter arterial with steady traction.'
                    : ($segScore < 50 ? 'Moderate winter surface; watch coastal gusts.' : 'Elevated winter caution advised on this stretch.');

                return $seg;
            }, $route['segments'] ?? [], array_keys($route['segments'] ?? []));

            return $route;
        }, $routes, array_keys($routes));
    }

    /**
     * @param  array<int, array<string, mixed>>  $routes
     * @return array<int, array<string, mixed>>
     */
    private function rankByPreference(array $routes, string $preference): array
    {
        usort($routes, static function (array $a, array $b) use ($preference): int {
            if ($preference === 'fastest') {
                return ($a['duration_min'] <=> $b['duration_min']) ?: ($a['risk_score'] <=> $b['risk_score']);
            }
            if ($preference === 'balanced') {
                $scoreA = ($a['risk_score'] * 0.6) + ($a['duration_min'] * 1.1);
                $scoreB = ($b['risk_score'] * 0.6) + ($b['duration_min'] * 1.1);

                return $scoreA <=> $scoreB;
            }

            return ($a['risk_score'] <=> $b['risk_score']) ?: ($a['duration_min'] <=> $b['duration_min']);
        });

        foreach ($routes as $idx => &$route) {
            $route['recommended'] = $idx === 0;
        }
        unset($route);

        return array_values($routes);
    }

    private function resolveVehicleType(mixed $vehicleTypeId): ?VehicleType
    {
        if ($vehicleTypeId) {
            $match = VehicleType::query()->find($vehicleTypeId);
            if ($match) {
                return $match;
            }
        }

        return VehicleType::query()->orderBy('base_fare')->first();
    }

    private function estimateFare(float $distanceKm, int $durationMin, ?VehicleType $vehicleType): float
    {
        $base = (float) ($vehicleType?->base_fare ?? 6.50);
        $perKm = (float) ($vehicleType?->per_km_rate ?? 1.85);
        $perMin = (float) ($vehicleType?->per_minute_rate ?? 0.35);

        return round($base + ($distanceKm * $perKm) + ($durationMin * $perMin), 2);
    }

    private function riskTier(int $score): string
    {
        return match (true) {
            $score < 25 => 'low',
            $score < 50 => 'moderate',
            $score < 75 => 'elevated',
            default => 'high',
        };
    }
}
