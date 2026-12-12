<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\RouteRiskPrediction;
use App\Models\User;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_analytics_aggregation_api_computes_live_kpis_breakdowns_and_csv_export(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $this->actingAs($customer)->getJson(route('admin.api.analytics.index'))->assertForbidden();

        $sedan = VehicleType::create([
            'name' => 'Standard Taxi',
            'description' => 'City',
            'passenger_capacity' => 4,
            'luggage_capacity' => 3,
            'base_fare' => 6.50,
            'per_km_rate' => 1.85,
            'per_minute_rate' => 0.35,
        ]);

        $van = VehicleType::create([
            'name' => 'Group Van',
            'description' => '8 pax',
            'passenger_capacity' => 8,
            'luggage_capacity' => 8,
            'base_fare' => 12.00,
            'per_km_rate' => 2.40,
            'per_minute_rate' => 0.50,
        ]);

        $driver = Driver::create([
            'code' => 'DRV-701',
            'name' => 'Mikko Analytics',
            'email' => 'mikko.a@arctichero.fi',
            'phone' => '+358 40 701 0001',
            'license_number' => 'FI-701',
            'license_expires_at' => today()->addYear(),
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        Booking::create([
            'booking_code' => 'AH-AN-001',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $sedan->id,
            'driver_id' => $driver->id,
            'pickup_address' => 'Oulu Market Square',
            'destination_address' => 'Oulu Airport',
            'booking_date' => today()->toDateString(),
            'booking_time' => '09:00:00',
            'passengers' => 2,
            'luggage_count' => 2,
            'base_fare' => 6.50,
            'distance_fare' => 28.50,
            'time_fare' => 5.00,
            'total_fare' => 40.00,
            'status' => Booking::COMPLETED,
            'estimated_risk_score' => 18,
        ]);

        Booking::create([
            'booking_code' => 'AH-AN-002',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $van->id,
            'driver_id' => $driver->id,
            'pickup_address' => 'Oulu Airport',
            'destination_address' => 'Nallikari',
            'booking_date' => today()->subDays(2)->toDateString(),
            'booking_time' => '14:00:00',
            'passengers' => 6,
            'luggage_count' => 6,
            'base_fare' => 12.00,
            'distance_fare' => 40.00,
            'time_fare' => 8.00,
            'total_fare' => 60.00,
            'status' => Booking::COMPLETED,
            'estimated_risk_score' => 34,
        ]);

        Booking::create([
            'booking_code' => 'AH-AN-003',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $sedan->id,
            'pickup_address' => 'Oulu Station',
            'destination_address' => 'University of Oulu',
            'booking_date' => today()->toDateString(),
            'booking_time' => '16:00:00',
            'passengers' => 1,
            'luggage_count' => 0,
            'base_fare' => 6.50,
            'distance_fare' => 10.00,
            'time_fare' => 3.50,
            'total_fare' => 20.00,
            'status' => Booking::CANCELLED,
            'estimated_risk_score' => 16,
        ]);

        RouteRiskPrediction::create([
            'origin_lat' => 65.01,
            'origin_lng' => 25.46,
            'destination_lat' => 64.93,
            'destination_lng' => 25.35,
            'source' => 'api',
            'model_version' => 'oulu-gbdt-v2.1',
            'recommended_risk_score' => 20,
            'routes_count' => 3,
            'routes_payload' => [],
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.api.analytics.index', ['range' => '7d']))
            ->assertOk()
            ->assertJsonPath('kpis.revenue', 100)
            ->assertJsonPath('kpis.bookings', 3)
            ->assertJsonPath('kpis.avg_fare', 50)
            ->assertJsonPath('kpis.avg_risk_score', 20)
            ->assertJsonPath('drivers.0.name', 'Mikko Analytics')
            ->assertJsonPath('drivers.0.trips', 2);

        $csvResponse = $this->actingAs($admin)
            ->get(route('admin.api.analytics.export', ['range' => '7d']))
            ->assertOk();

        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Period,Bookings,Completed,"Revenue (EUR)","Avg ML Risk Score"', $csvContent);
        $this->assertStringContainsString('40.00', $csvContent);
    }
}
