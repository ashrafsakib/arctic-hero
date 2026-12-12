<?php

namespace App\Services\Risk;

use App\Contracts\RiskPredictionServiceInterface;
use App\Models\Booking;
use App\Models\RouteRiskPrediction;
use App\Services\Integrations\ExternalApiClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MlRiskPredictionService implements RiskPredictionServiceInterface
{
    public function __construct(private readonly ExternalApiClient $client)
    {
    }

    public function scoreRoutes(array $routes, array $context = []): array
    {
        $startedAt = microtime(true);
        $driver = (string) config('phase2.ml_risk.driver', 'heuristic');
        $baseUrl = (string) config('phase2.ml_risk.base_url', '');
        $timeWindow = (string) ($context['time_window'] ?? 'evening');

        $source = 'fallback';
        $modelVersion = (string) config('phase2.ml_risk.model_version', 'arctic-risk-v1.0-local');
        $weatherContext = $this->defaultWeatherContext($timeWindow);
        $scoredRoutes = null;

        if ($driver === 'http' && $baseUrl !== '') {
            $remote = $this->requestExternalPrediction($baseUrl, $routes, $context);
            if ($remote !== null) {
                $source = 'api';
                $modelVersion = (string) ($remote['model_version'] ?? $modelVersion);
                $weatherContext = is_array($remote['weather_context'] ?? null)
                    ? $remote['weather_context']
                    : $weatherContext;
                $scoredRoutes = $this->mergeRemoteScores($routes, $remote['routes'] ?? []);
            }
        }

        if ($scoredRoutes === null) {
            $scoredRoutes = $this->scoreDeterministicWinterModel($routes, $timeWindow);
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
        $disclaimer = (string) config('phase2.ml_risk.disclaimer');

        $this->logPrediction(
            $scoredRoutes,
            $context,
            $source,
            $modelVersion,
            $latencyMs,
            $weatherContext
        );

        return [
            'source' => $source,
            'model_version' => $modelVersion,
            'latency_ms' => $latencyMs,
            'routes' => $scoredRoutes,
            'weather_context' => $weatherContext,
            'disclaimer' => $disclaimer,
        ];
    }

    public function health(): array
    {
        $baseUrl = (string) config('phase2.ml_risk.base_url', '');

        return [
            'driver' => config('phase2.ml_risk.driver', 'heuristic'),
            'configured' => $baseUrl !== '',
            'model_version' => config('phase2.ml_risk.model_version'),
            'cache_ttl_seconds' => config('phase2.ml_risk.cache_ttl_seconds', 300),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $routes
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>|null
     */
    private function requestExternalPrediction(string $baseUrl, array $routes, array $context): ?array
    {
        $payload = [
            'origin' => $context['origin'] ?? null,
            'destination' => $context['destination'] ?? null,
            'time_window' => $context['time_window'] ?? 'evening',
            'routes' => array_map(static fn (array $r): array => [
                'id' => $r['id'],
                'distance_km' => $r['distance_km'],
                'duration_min' => $r['duration_min'],
                'segments' => $r['segments'] ?? [],
            ], $routes),
        ];

        $cacheTtl = (int) config('phase2.ml_risk.cache_ttl_seconds', 300);
        $cacheKey = 'phase2:ml_risk:'.sha1(json_encode($payload));

        $fetcher = function () use ($baseUrl, $payload): ?array {
            $url = rtrim($baseUrl, '/').'/predict';
            $response = $this->client->postJson(
                $url,
                $payload,
                (int) config('phase2.ml_risk.timeout_seconds', 5),
                (int) config('phase2.ml_risk.retries', 1),
                config('phase2.ml_risk.token') ? (string) config('phase2.ml_risk.token') : null
            );

            if (! $response['ok'] || ! is_array($response['data']['routes'] ?? null)) {
                return null;
            }

            return $response['data'];
        };

        if ($cacheTtl > 0) {
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }

            $fresh = $fetcher();
            if ($fresh !== null) {
                Cache::put($cacheKey, $fresh, $cacheTtl);
            }

            return $fresh;
        }

        return $fetcher();
    }

    /**
     * @param  array<int, array<string, mixed>>  $routes
     * @param  array<int, array<string, mixed>>  $remoteRoutes
     * @return array<int, array<string, mixed>>
     */
    private function mergeRemoteScores(array $routes, array $remoteRoutes): array
    {
        $byId = [];
        foreach ($remoteRoutes as $idx => $item) {
            $key = (string) ($item['id'] ?? $idx);
            $byId[$key] = $item;
        }

        return array_map(function (array $route, int $idx) use ($byId): array {
            $pred = $byId[(string) $route['id']] ?? $byId[(string) $idx] ?? [];
            $score = $this->clampScore($pred['risk_score'] ?? 30);

            $route['risk_score'] = $score;
            $route['risk_level'] = $this->riskTier($score);
            $route['confidence_pct'] = $this->clampScore($pred['confidence_pct'] ?? 88);
            $route['summary'] = (string) ($pred['summary'] ?? 'Scored by external Arctic Hero ML risk model.');
            $route['factors'] = is_array($pred['factors'] ?? null) && $pred['factors'] !== []
                ? array_values(array_map('strval', $pred['factors']))
                : ['ML winter risk estimate'];

            $rawBreakdown = is_array($pred['risk_breakdown'] ?? null) ? $pred['risk_breakdown'] : [];
            $route['risk_breakdown'] = [
                'road_surface' => $this->clampScore($rawBreakdown['road_surface'] ?? $score),
                'lighting_visibility' => $this->clampScore($rawBreakdown['lighting_visibility'] ?? $score),
                'traffic_conflicts' => $this->clampScore($rawBreakdown['traffic_conflicts'] ?? $score),
                'historical_incidents' => $this->clampScore($rawBreakdown['historical_incidents'] ?? $score),
            ];

            $remoteSegs = is_array($pred['segments'] ?? null) ? $pred['segments'] : [];
            $route['segments'] = array_map(function (array $seg, int $sIdx) use ($remoteSegs, $score): array {
                $rSeg = $remoteSegs[$sIdx] ?? [];
                $segScore = $this->clampScore($rSeg['risk_score'] ?? $score);
                $seg['risk_score'] = $segScore;
                $seg['note'] = (string) ($rSeg['note'] ?? $this->segmentNote($segScore));

                return $seg;
            }, $route['segments'] ?? [], array_keys($route['segments'] ?? []));

            return $route;
        }, $routes, array_keys($routes));
    }

    /**
     * @param  array<int, array<string, mixed>>  $routes
     * @return array<int, array<string, mixed>>
     */
    private function scoreDeterministicWinterModel(array $routes, string $timeWindow): array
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
                'summary' => 'Primary arterial corridor with full street lighting and priority winter snow clearance.',
                'factors' => ['Salted primary arterials', 'Full LED street lighting', 'Low intersection conflict score'],
            ],
            1 => [
                'base' => 40,
                'confidence' => 86,
                'summary' => 'Direct express corridor with shorter ETA and moderate coastal crosswind exposure.',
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
            $score = $this->clampScore($profile['base'] + $timeDelta);

            $route['risk_score'] = $score;
            $route['risk_level'] = $this->riskTier($score);
            $route['confidence_pct'] = $profile['confidence'];
            $route['summary'] = $profile['summary'];
            $route['factors'] = $profile['factors'];
            $route['risk_breakdown'] = [
                'road_surface' => $this->clampScore($score + 4),
                'lighting_visibility' => $this->clampScore($score + ($timeDelta >= 14 ? 10 : -3)),
                'traffic_conflicts' => $this->clampScore($score - 3),
                'historical_incidents' => $this->clampScore($score + 2),
            ];

            $route['segments'] = array_map(function (array $seg, int $sIdx) use ($score): array {
                $segScore = $this->clampScore($score + ($sIdx === 1 ? 7 : ($sIdx === 0 ? -4 : -1)));
                $seg['risk_score'] = $segScore;
                $seg['note'] = $this->segmentNote($segScore);

                return $seg;
            }, $route['segments'] ?? [], array_keys($route['segments'] ?? []));

            return $route;
        }, $routes, array_keys($routes));
    }

    /**
     * @param  array<int, array<string, mixed>>  $scoredRoutes
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $weatherContext
     */
    private function logPrediction(
        array $scoredRoutes,
        array $context,
        string $source,
        string $modelVersion,
        int $latencyMs,
        array $weatherContext
    ): void {
        if (! Schema::hasTable('route_risk_predictions')) {
            return;
        }

        try {
            $safest = collect($scoredRoutes)->sortBy('risk_score')->first();
            $origin = $context['origin'] ?? [];
            $destination = $context['destination'] ?? [];

            RouteRiskPrediction::create([
                'booking_id' => $context['booking_id'] ?? null,
                'requested_by' => $context['user_id'] ?? null,
                'origin_name' => $origin['name'] ?? null,
                'origin_lat' => (float) ($origin['lat'] ?? 65.0136),
                'origin_lng' => (float) ($origin['lng'] ?? 25.4648),
                'destination_name' => $destination['name'] ?? null,
                'destination_lat' => (float) ($destination['lat'] ?? 64.9296),
                'destination_lng' => (float) ($destination['lng'] ?? 25.3546),
                'time_window' => (string) ($context['time_window'] ?? 'evening'),
                'preference' => (string) ($context['preference'] ?? 'safest'),
                'source' => $source,
                'model_version' => $modelVersion,
                'recommended_route_id' => $safest['id'] ?? null,
                'recommended_risk_score' => (int) ($safest['risk_score'] ?? 0),
                'routes_count' => count($scoredRoutes),
                'latency_ms' => $latencyMs,
                'weather_context' => $weatherContext,
                'routes_payload' => array_map(static fn (array $r): array => [
                    'id' => $r['id'],
                    'name' => $r['name'],
                    'distance_km' => $r['distance_km'],
                    'duration_min' => $r['duration_min'],
                    'risk_score' => $r['risk_score'],
                    'risk_level' => $r['risk_level'],
                ], $scoredRoutes),
            ]);

            if (! empty($context['booking_id']) && $safest) {
                Booking::query()
                    ->where('id', $context['booking_id'])
                    ->update([
                        'selected_route_id' => $safest['id'],
                        'estimated_risk_score' => (int) $safest['risk_score'],
                    ]);
            }
        } catch (Throwable $exception) {
            Log::warning('Failed to persist route risk prediction audit log.', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultWeatherContext(string $timeWindow): array
    {
        return [
            'temperature_c' => $timeWindow === 'night' ? -11 : -7,
            'condition' => $timeWindow === 'night' ? 'Clear frost & black-ice risk' : 'Light snow & coastal wind',
            'visibility_km' => $timeWindow === 'daylight' ? 9.0 : 6.5,
            'road_surface' => 'Packed winter snow · salted arterials',
        ];
    }

    private function clampScore(mixed $value): int
    {
        return max(0, min(100, (int) round((float) $value)));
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

    private function segmentNote(int $score): string
    {
        return match (true) {
            $score < 25 => 'Well-maintained winter arterial with steady traction.',
            $score < 50 => 'Moderate winter surface; watch coastal crosswinds.',
            $score < 75 => 'Elevated winter caution advised on this stretch.',
            default => 'High-risk winter segment; avoid if alternative available.',
        };
    }
}
