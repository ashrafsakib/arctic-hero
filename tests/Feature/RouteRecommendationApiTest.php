<?php

namespace Tests\Feature;

use App\Models\Location;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RouteRecommendationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_recommendation_api_returns_ranked_corridors_and_respects_preference(): void
    {
        $payload = [
            'origin' => ['name' => 'Oulu Market Square', 'lat' => 65.0136, 'lng' => 25.4648],
            'destination' => ['name' => 'Oulu Airport (OUL)', 'lat' => 64.9296, 'lng' => 25.3546],
            'time_window' => 'night',
            'preference' => 'safest',
        ];

        $safestResponse = $this->postJson(route('api.safe-routing.evaluate'), $payload)
            ->assertOk()
            ->assertJsonStructure([
                'source',
                'routing_source',
                'model_version',
                'evaluated_at',
                'weather_context',
                'disclaimer',
                'routes' => [
                    '*' => ['id', 'name', 'distance_km', 'duration_min', 'estimated_fare', 'risk_score', 'risk_level', 'recommended', 'risk_breakdown', 'segments'],
                ],
            ]);

        $safestRoutes = $safestResponse->json('routes');
        $this->assertCount(3, $safestRoutes);
        $this->assertTrue($safestRoutes[0]['recommended']);
        $this->assertLessThanOrEqual($safestRoutes[1]['risk_score'], $safestRoutes[0]['risk_score']);

        // Fastest preference ranks lowest ETA first
        $fastestResponse = $this->postJson(route('api.safe-routing.evaluate'), [
            ...$payload,
            'preference' => 'fastest',
        ])->assertOk();

        $fastestRoutes = $fastestResponse->json('routes');
        $this->assertLessThanOrEqual($fastestRoutes[1]['duration_min'], $fastestRoutes[0]['duration_min']);
    }

    public function test_osrm_routing_engine_parses_geojson_alternatives_and_falls_back_on_error(): void
    {
        config([
            'phase2.routing.driver' => 'osrm',
            'phase2.routing.base_url' => 'https://osrm.arctichero.test',
            'phase2.routing.retries' => 0,
        ]);

        Http::fake([
            'https://osrm.arctichero.test/route/v1/driving/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    [
                        'distance' => 15400,
                        'duration' => 1260,
                        'geometry' => [
                            'type' => 'LineString',
                            'coordinates' => [
                                [25.4648, 65.0136],
                                [25.4420, 64.9720],
                                [25.3980, 64.9480],
                                [25.3546, 64.9296],
                            ],
                        ],
                    ],
                    [
                        'distance' => 14100,
                        'duration' => 1080,
                        'geometry' => [
                            'type' => 'LineString',
                            'coordinates' => [
                                [25.4648, 65.0136],
                                [25.4100, 64.9800],
                                [25.3546, 64.9296],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $response = $this->postJson(route('api.safe-routing.evaluate'), [
            'origin' => ['name' => 'Market Square', 'lat' => 65.0136, 'lng' => 25.4648],
            'destination' => ['name' => 'Oulu Airport', 'lat' => 64.9296, 'lng' => 25.3546],
            'preference' => 'safest',
        ])
            ->assertOk()
            ->assertJsonPath('routing_source', 'osrm');

        $this->assertCount(2, $response->json('routes'));
        $this->assertSame(15.4, $response->json('routes.0.distance_km'));
        // GeoJSON [lng, lat] converted to Leaflet [lat, lng]
        $this->assertSame([65.0136, 25.4648], $response->json('routes.0.segments.0.coordinates.0'));
    }

    public function test_osrm_routing_engine_falls_back_gracefully_when_upstream_fails(): void
    {
        config([
            'phase2.routing.driver' => 'osrm',
            'phase2.routing.base_url' => 'https://osrm-down.arctichero.test',
            'phase2.routing.retries' => 0,
        ]);

        Http::fake([
            'https://osrm-down.arctichero.test/*' => Http::response(['message' => 'down'], 500),
        ]);

        $this->postJson(route('api.safe-routing.evaluate'), [
            'origin' => ['name' => 'Market Square', 'lat' => 65.0136, 'lng' => 25.4648],
            'destination' => ['name' => 'Oulu Airport', 'lat' => 64.9296, 'lng' => 25.3546],
        ])
            ->assertOk()
            ->assertJsonPath('routing_source', 'heuristic');
    }

    public function test_route_evaluation_validates_coordinates_and_corridors_endpoint_returns_active_stops(): void
    {
        $this->postJson(route('api.safe-routing.evaluate'), [
            'origin' => ['lat' => 999, 'lng' => 25.46],
            'destination' => ['lat' => 64.92, 'lng' => 25.35],
        ])->assertUnprocessable()->assertJsonValidationErrors('origin.lat');

        Location::create([
            'name' => 'Nallikari Beach',
            'address' => 'Nallikarinranta, Oulu',
            'category' => 'coastal',
            'latitude' => 65.0294,
            'longitude' => 25.4055,
            'status' => 'active',
        ]);

        $this->getJson(route('api.safe-routing.corridors'))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('locations.0.name', 'Nallikari Beach');
    }
}
