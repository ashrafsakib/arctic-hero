<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\RouteRiskPrediction;
use App\Models\User;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MlRiskPredictionBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_external_ml_risk_api_scores_routes_logs_prediction_and_updates_booking(): void
    {
        config([
            'phase2.ml_risk.driver' => 'http',
            'phase2.ml_risk.base_url' => 'https://ml-research.arctichero.test',
            'phase2.ml_risk.token' => 'research-token-123',
            'phase2.ml_risk.retries' => 0,
            'phase2.ml_risk.cache_ttl_seconds' => 0,
        ]);

        Http::fake([
            'https://ml-research.arctichero.test/predict' => Http::response([
                'model_version' => 'oulu-gbdt-v2.1',
                'weather_context' => ['temperature_c' => -12, 'condition' => 'Heavy snow', 'visibility_km' => 3.0],
                'routes' => [
                    [
                        'id' => 'route-safe',
                        'risk_score' => 19,
                        'confidence_pct' => 94,
                        'summary' => 'Low winter collision probability on salted arterial.',
                        'factors' => ['Fresh plowing', 'Low historical winter incidents'],
                        'risk_breakdown' => ['road_surface' => 18, 'lighting_visibility' => 15, 'traffic_conflicts' => 22, 'historical_incidents' => 20],
                    ],
                    [
                        'id' => 'route-fastest',
                        'risk_score' => 52,
                        'confidence_pct' => 89,
                        'summary' => 'Elevated drifting snow risk along coast.',
                    ],
                    [
                        'id' => 'route-bypass',
                        'risk_score' => 140, // Should clamp cleanly to 100
                        'confidence_pct' => 81,
                    ],
                ],
            ], 200),
        ]);

        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $type = VehicleType::create([
            'name' => 'Standard Taxi',
            'description' => 'City',
            'passenger_capacity' => 4,
            'luggage_capacity' => 3,
            'base_fare' => 6.50,
            'per_km_rate' => 1.85,
            'per_minute_rate' => 0.35,
        ]);
        $booking = Booking::create([
            'booking_code' => 'AH-ML-001',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $type->id,
            'pickup_address' => 'Oulu Market Square',
            'destination_address' => 'Oulu Airport',
            'booking_date' => today(),
            'booking_time' => '18:00:00',
            'passengers' => 2,
            'luggage_count' => 2,
            'base_fare' => 6.50,
            'distance_fare' => 28.00,
            'time_fare' => 5.00,
            'total_fare' => 39.50,
            'status' => Booking::PENDING,
        ]);

        $response = $this->actingAs($customer)
            ->postJson(route('api.safe-routing.evaluate'), [
                'origin' => ['name' => 'Oulu Market Square', 'lat' => 65.0136, 'lng' => 25.4648],
                'destination' => ['name' => 'Oulu Airport', 'lat' => 64.9296, 'lng' => 25.3546],
                'time_window' => 'evening',
                'preference' => 'safest',
                'booking_id' => $booking->id,
            ])
            ->assertOk()
            ->assertJsonPath('source', 'api')
            ->assertJsonPath('model_version', 'oulu-gbdt-v2.1')
            ->assertJsonPath('routes.0.risk_score', 19)
            ->assertJsonPath('routes.2.risk_score', 100);

        Http::assertSent(fn ($req) => $req->hasHeader('Authorization', 'Bearer research-token-123'));

        $this->assertDatabaseHas('route_risk_predictions', [
            'booking_id' => $booking->id,
            'requested_by' => $customer->id,
            'source' => 'api',
            'model_version' => 'oulu-gbdt-v2.1',
            'recommended_risk_score' => 19,
        ]);

        $this->assertSame(19, $booking->fresh()->estimated_risk_score);
        $this->assertSame('route-safe', $booking->fresh()->selected_route_id);

        // Verify admin ML audit log endpoint
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)
            ->getJson(route('admin.api.ml-predictions.index'))
            ->assertOk()
            ->assertJsonPath('meta.summary.total_predictions', 1)
            ->assertJsonPath('meta.summary.external_api_count', 1)
            ->assertJsonPath('data.0.model_version', 'oulu-gbdt-v2.1');
    }

    public function test_ml_risk_service_falls_back_and_logs_when_external_model_is_unavailable(): void
    {
        config([
            'phase2.ml_risk.driver' => 'http',
            'phase2.ml_risk.base_url' => 'https://ml-down.arctichero.test',
            'phase2.ml_risk.retries' => 0,
            'phase2.ml_risk.cache_ttl_seconds' => 0,
        ]);

        Http::fake([
            'https://ml-down.arctichero.test/*' => Http::response(['error' => 'service unavailable'], 503),
        ]);

        $this->postJson(route('api.safe-routing.evaluate'), [
            'origin' => ['name' => 'Market Square', 'lat' => 65.0136, 'lng' => 25.4648],
            'destination' => ['name' => 'Nallikari', 'lat' => 65.0294, 'lng' => 25.4055],
            'time_window' => 'night',
        ])
            ->assertOk()
            ->assertJsonPath('source', 'fallback');

        $this->assertSame(1, RouteRiskPrediction::where('source', 'fallback')->count());
    }
}
