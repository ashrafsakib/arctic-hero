<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\NotificationPreference;
use App\Models\RouteRiskPrediction;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleMaintenanceLog;
use App\Models\VehicleType;
use Database\Seeders\Phase2Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2SchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase2_models_relationships_and_compliance_rules_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $type = VehicleType::create([
            'name' => 'Standard Taxi',
            'description' => 'City & Airport',
            'passenger_capacity' => 4,
            'luggage_capacity' => 3,
            'base_fare' => 6.50,
            'per_km_rate' => 1.85,
            'per_minute_rate' => 0.35,
        ]);

        $vehicle = Vehicle::create([
            'vehicle_type_id' => $type->id,
            'name' => 'Arctic Sedan 01',
            'registration_number' => 'ABC-123',
            'status' => 'active',
            'odometer_km' => 62000,
            'next_service_km' => 70000,
            'winter_tires' => 'Studded Nokian 10',
        ]);

        $driver = Driver::create([
            'code' => 'DRV-201',
            'name' => 'Mikko Test',
            'email' => 'mikko.test@arctichero.fi',
            'phone' => '+358 40 111 2233',
            'license_number' => 'FI-OUL-12345',
            'license_expires_at' => today()->addYear(),
            'status' => Driver::STATUS_AVAILABLE,
        ]);

        $doc = DriverDocument::create([
            'driver_id' => $driver->id,
            'document_type' => 'Taxi Driver Permit',
            'document_number' => 'TDP-1001',
            'issued_at' => today()->subYear(),
            'expires_at' => today()->addYear(),
            'status' => DriverDocument::STATUS_VERIFIED,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        $this->assertSame(DriverDocument::STATUS_VERIFIED, $driver->fresh('documents')->compliance_status);
        $this->assertTrue($driver->fresh('documents')->isDispatchEligible());

        // Expired document automatically flags driver as expired & ineligible
        $doc->update(['expires_at' => today()->subDay()]);
        $this->assertSame(DriverDocument::STATUS_EXPIRED, $driver->fresh('documents')->compliance_status);
        $this->assertFalse($driver->fresh('documents')->isDispatchEligible());

        // Vehicle assignment & maintenance relationships
        $assignment = VehicleAssignment::create([
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'shift_window' => 'Morning (06:00–14:00)',
            'is_active' => true,
            'assigned_by' => $admin->id,
        ]);

        $log = VehicleMaintenanceLog::create([
            'vehicle_id' => $vehicle->id,
            'service_type' => 'Winter Brake Check',
            'priority' => 'high',
            'scheduled_date' => today()->addDays(2),
            'workshop' => 'Oulu AutoHuolto',
            'estimated_cost' => 320.00,
            'status' => VehicleMaintenanceLog::STATUS_SCHEDULED,
            'logged_by' => $admin->id,
        ]);

        $this->assertSame($assignment->id, $vehicle->activeAssignment->id);
        $this->assertSame($driver->id, $vehicle->activeAssignment->driver->id);
        $this->assertCount(1, $vehicle->maintenanceLogs);
        $this->assertSame($log->id, $vehicle->maintenanceLogs->first()->id);

        // Booking dispatch & ML prediction logging relationships
        $booking = Booking::create([
            'booking_code' => 'AH-P2-001',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $type->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'pickup_address' => 'Oulu Market Square',
            'destination_address' => 'Oulu Airport',
            'booking_date' => today(),
            'booking_time' => '10:00:00',
            'passengers' => 2,
            'luggage_count' => 2,
            'base_fare' => 6.50,
            'distance_fare' => 28.00,
            'time_fare' => 5.00,
            'total_fare' => 39.50,
            'status' => Booking::CONFIRMED,
            'dispatch_status' => 'dispatched',
            'estimated_risk_score' => 18,
            'multi_stop_itinerary' => [['name' => 'Market Square'], ['name' => 'Oulu Airport']],
        ]);

        $prediction = RouteRiskPrediction::create([
            'booking_id' => $booking->id,
            'requested_by' => $customer->id,
            'origin_name' => 'Oulu Market Square',
            'origin_lat' => 65.0136,
            'origin_lng' => 25.4648,
            'destination_name' => 'Oulu Airport',
            'destination_lat' => 64.9296,
            'destination_lng' => 25.3546,
            'source' => 'fallback',
            'model_version' => 'arctic-risk-v1.0-local',
            'recommended_route_id' => 'route-safe',
            'recommended_risk_score' => 18,
            'routes_count' => 3,
            'routes_payload' => [['id' => 'route-safe', 'risk_score' => 18]],
        ]);

        $this->assertSame($driver->id, $booking->driver->id);
        $this->assertSame($vehicle->id, $booking->vehicle->id);
        $this->assertSame($prediction->id, $booking->riskPredictions->first()->id);

        // Notification preference creation helper
        $prefs = NotificationPreference::forUser($customer);
        $this->assertTrue($prefs->reminder_24h);
        $this->assertSame($customer->id, $customer->notificationPreference->user_id);
    }

    public function test_phase2_seeder_is_idempotent(): void
    {
        $this->seed(Phase2Seeder::class);
        $this->seed(Phase2Seeder::class);

        $this->assertSame(4, Driver::count());
        $this->assertGreaterThanOrEqual(8, DriverDocument::count());
    }
}
