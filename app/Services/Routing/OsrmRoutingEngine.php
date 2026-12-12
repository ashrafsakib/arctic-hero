<?php

namespace App\Services\Routing;

use App\Contracts\RoutingEngineInterface;
use App\Services\Integrations\ExternalApiClient;

class OsrmRoutingEngine implements RoutingEngineInterface
{
    public function __construct(private readonly ExternalApiClient $client)
    {
    }

    public function alternatives(array $origin, array $destination, array $options = []): array
    {
        $baseUrl = (string) config('phase2.routing.base_url', '');
        $driver = (string) config('phase2.routing.driver', 'heuristic');

        if ($driver !== 'heuristic' && $baseUrl !== '') {
            $osrmRoutes = $this->fetchFromOsrm($baseUrl, $origin, $destination);
            if ($osrmRoutes !== []) {
                return [
                    'source' => 'osrm',
                    'routes' => $osrmRoutes,
                ];
            }
        }

        return [
            'source' => 'heuristic',
            'routes' => $this->buildHeuristicCorridors($origin, $destination),
        ];
    }

    public function health(): array
    {
        $baseUrl = (string) config('phase2.routing.base_url', '');

        return [
            'driver' => config('phase2.routing.driver', 'heuristic'),
            'configured' => $baseUrl !== '',
            'timeout_seconds' => config('phase2.routing.timeout_seconds', 6),
        ];
    }

    /**
     * @param  array{lat: float, lng: float, name?: string}  $origin
     * @param  array{lat: float, lng: float, name?: string}  $destination
     * @return array<int, array<string, mixed>>
     */
    private function fetchFromOsrm(string $baseUrl, array $origin, array $destination): array
    {
        $coords = sprintf(
            '%F,%F;%F,%F',
            (float) $origin['lng'],
            (float) $origin['lat'],
            (float) $destination['lng'],
            (float) $destination['lat']
        );

        $url = rtrim($baseUrl, '/')."/route/v1/driving/{$coords}";
        $headers = [];
        $apiKey = config('phase2.routing.api_key');
        if ($apiKey) {
            $headers['X-API-Key'] = (string) $apiKey;
        }

        $response = $this->client->getJson(
            $url,
            [
                'alternatives' => 'true',
                'overview' => 'full',
                'geometries' => 'geojson',
                'steps' => 'false',
            ],
            (int) config('phase2.routing.timeout_seconds', 6),
            (int) config('phase2.routing.retries', 1),
            null,
            $headers
        );

        if (! $response['ok'] || ! is_array($response['data']['routes'] ?? null)) {
            return [];
        }

        $originName = (string) ($origin['name'] ?? 'Origin');
        $destName = (string) ($destination['name'] ?? 'Destination');
        $max = (int) config('phase2.routing.max_alternatives', 3);

        $labels = [
            ['id' => 'route-primary', 'label' => 'Primary Arterial Route', 'tag' => 'Primary'],
            ['id' => 'route-alt-1', 'label' => 'Alternative Corridor', 'tag' => 'Alternative'],
            ['id' => 'route-alt-2', 'label' => 'Secondary Bypass', 'tag' => 'Bypass'],
        ];

        $parsed = [];
        foreach (array_slice($response['data']['routes'], 0, $max) as $idx => $rawRoute) {
            $geoCoords = $rawRoute['geometry']['coordinates'] ?? [];
            if (! is_array($geoCoords) || count($geoCoords) < 2) {
                continue;
            }

            // Convert GeoJSON [lng, lat] to Leaflet [lat, lng]
            $latLngs = array_map(
                static fn (array $pt): array => [round((float) $pt[1], 5), round((float) $pt[0], 5)],
                $geoCoords
            );

            $distanceKm = max(0.5, round(((float) ($rawRoute['distance'] ?? 1000)) / 1000, 1));
            $durationMin = max(3, (int) ceil(((float) ($rawRoute['duration'] ?? 180)) / 60));
            $meta = $labels[$idx] ?? ['id' => "route-{$idx}", 'label' => "Corridor ".($idx + 1), 'tag' => 'Alternative'];

            $parsed[] = [
                'id' => $meta['id'],
                'name' => "{$meta['label']} ({$originName} → {$destName})",
                'tag' => $meta['tag'],
                'distance_km' => $distanceKm,
                'duration_min' => $durationMin,
                'profile_index' => $idx,
                'segments' => $this->splitIntoSegments($meta['id'], $originName, $destName, $latLngs, $distanceKm),
            ];
        }

        return $parsed;
    }

    /**
     * Deterministic 3-corridor Oulu routing fallback when no external OSRM host is reachable.
     *
     * @param  array{lat: float, lng: float, name?: string}  $origin
     * @param  array{lat: float, lng: float, name?: string}  $destination
     * @return array<int, array<string, mixed>>
     */
    private function buildHeuristicCorridors(array $origin, array $destination): array
    {
        $originName = (string) ($origin['name'] ?? 'Pickup');
        $destName = (string) ($destination['name'] ?? 'Destination');
        $baseKm = $this->haversineRoadKm((float) $origin['lat'], (float) $origin['lng'], (float) $destination['lat'], (float) $destination['lng']);
        $winterSpeed = max(20.0, (float) config('phase2.routing.default_winter_speed_kmh', 36.0));

        $profiles = [
            [
                'id' => 'route-safe',
                'name' => "Recommended Arterial Corridor ({$originName} → {$destName})",
                'tag' => 'Lowest risk',
                'dist_factor' => 1.07,
                'speed_factor' => 1.02,
                'curve' => [0.008, 0.013],
                'profile_index' => 0,
            ],
            [
                'id' => 'route-fastest',
                'name' => "Direct Express Corridor ({$originName} → {$destName})",
                'tag' => 'Fastest ETA',
                'dist_factor' => 0.96,
                'speed_factor' => 1.16,
                'curve' => [-0.004, -0.006],
                'profile_index' => 1,
            ],
            [
                'id' => 'route-bypass',
                'name' => "Secondary Perimeter Bypass ({$originName} → {$destName})",
                'tag' => 'Higher risk',
                'dist_factor' => 1.18,
                'speed_factor' => 0.94,
                'curve' => [-0.014, -0.019],
                'profile_index' => 2,
            ],
        ];

        $routes = [];
        foreach ($profiles as $profile) {
            $distanceKm = max(1.0, round($baseKm * $profile['dist_factor'], 1));
            $durationMin = max(5, (int) ceil(($distanceKm / ($winterSpeed * $profile['speed_factor'])) * 60));

            $coords = [];
            for ($step = 0; $step <= 6; $step++) {
                $t = $step / 6;
                $arc = sin(M_PI * $t);
                $coords[] = [
                    round((float) $origin['lat'] + ((float) $destination['lat'] - (float) $origin['lat']) * $t + $profile['curve'][0] * $arc, 5),
                    round((float) $origin['lng'] + ((float) $destination['lng'] - (float) $origin['lng']) * $t + $profile['curve'][1] * $arc, 5),
                ];
            }

            $routes[] = [
                'id' => $profile['id'],
                'name' => $profile['name'],
                'tag' => $profile['tag'],
                'distance_km' => $distanceKm,
                'duration_min' => $durationMin,
                'profile_index' => $profile['profile_index'],
                'segments' => $this->splitIntoSegments($profile['id'], $originName, $destName, $coords, $distanceKm),
            ];
        }

        return $routes;
    }

    /**
     * @param  array<int, array{0: float, 1: float}>  $latLngs
     * @return array<int, array<string, mixed>>
     */
    private function splitIntoSegments(
        string $routeId,
        string $originName,
        string $destName,
        array $latLngs,
        float $totalKm
    ): array {
        $count = count($latLngs);
        $cut1 = max(1, (int) floor(($count - 1) / 3));
        $cut2 = max($cut1 + 1, (int) floor((($count - 1) * 2) / 3));

        $seg1 = array_slice($latLngs, 0, $cut1 + 1);
        $seg2 = array_slice($latLngs, $cut1, max(2, $cut2 - $cut1 + 1));
        $seg3 = array_slice($latLngs, min($cut2, $count - 2));

        $third = max(0.3, round($totalKm / 3, 1));
        $lastLen = max(0.3, round($totalKm - ($third * 2), 1));

        return [
            [
                'id' => "{$routeId}-seg-1",
                'name' => "{$originName} Departure Corridor",
                'length_km' => $third,
                'coordinates' => $seg1,
            ],
            [
                'id' => "{$routeId}-seg-2",
                'name' => 'Mid-Corridor Arterial Stretch',
                'length_km' => $third,
                'coordinates' => $seg2,
            ],
            [
                'id' => "{$routeId}-seg-3",
                'name' => "{$destName} Approach",
                'length_km' => $lastLen,
                'coordinates' => $seg3,
            ],
        ];
    }

    private function haversineRoadKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return max(1.2, 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a)) * 1.25);
    }
}
