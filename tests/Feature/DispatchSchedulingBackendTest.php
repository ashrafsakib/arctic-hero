<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DispatchSchedulingBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatch_enforces_compliance_capacity_and_overlap_conflicts_with_audit_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $sedanType = VehicleType::create([
            'name' => 'Standard Sedan',
            'description' => '4-seat sedan',
            'passenger_capacity' => 4,
            'luggage_capacity' => 3,
            'base_fare' => 6.50,
            'per_km_rate' => 1.85,
            'per_minute_rate' => 0.35,
        ]);

        $sedan = Vehicle::create([
            'vehicle_type_id' => $sedanType->id,
            'name' => 'Arctic Sedan 01',
            'registration_number' => 'ABC-123',
            'status' => 'active',
        ]);

        $driver = Driver::create([
            'code' => 'DRV-601',
            'name' => 'Mikko Dispatch',
            'email' => 'mikko.d@arctichero.fi',
            'phone' => '+358 40 300 0001',
            'license_number' => 'FI-601',
            'license_expires_at' => today()->addYear(),
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        VehicleAssignment::create([
            'vehicle_id' => $sedan->id,
            'driver_id' => $driver->id,
            'shift_window' => 'Day (10:00–18:00)',
            'is_active' => true,
        ]);

        $booking1 = Booking::create([
            'booking_code' => 'AH-DSP-001',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $sedanType->id,
            'pickup_address' => 'Oulu Market Square',
            'destination_address' => 'Oulu Airport',
            'booking_date' => today()->toDateString(),
            'booking_time' => '10:00:00',
            'passengers' => 2,
            'luggage_count' => 2,
            'base_fare' => 6.50,
            'distance_fare' => 28.00,
            'time_fare' => 5.00,
            'total_fare' => 39.50,
            'status' => Booking::PENDING,
        ]);

        $bookingOverlap = Booking::create([
            'booking_code' => 'AH-DSP-002',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $sedanType->id,
            'pickup_address' => 'Oulu Station',
            'destination_address' => 'Nallikari',
            'booking_date' => today()->toDateString(),
            'booking_time' => '10:20:00',
            'passengers' => 2,
            'luggage_count' => 1,
            'base_fare' => 6.50,
            'distance_fare' => 12.00,
            'time_fare' => 3.00,
            'total_fare' => 21.50,
            'status' => Booking::PENDING,
        ]);

        $bookingLargeGroup = Booking::create([
            'booking_code' => 'AH-DSP-003',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $sedanType->id,
            'pickup_address' => 'Oulu Airport',
            'destination_address' => 'Nallikari Holiday Village',
            'booking_date' => today()->toDateString(),
            'booking_time' => '15:00:00',
            'passengers' => 6,
            'luggage_count' => 5,
            'base_fare' => 6.50,
            'distance_fare' => 30.00,
            'time_fare' => 6.00,
            'total_fare' => 42.50,
            'status' => Booking::PENDING,
        ]);

        // 1. Dispatch booking1 cleanly — auto-pairs driver's active vehicle, promotes status to confirmed, logs audit history
        $this->actingAs($admin)
            ->patchJson(route('admin.api.dispatch.update', $booking1), [
                'driver_id' => $driver->id,
                'dispatch_status' => 'dispatched',
                'notes' => 'Flight AY434',
            ])
            ->assertOk()
            ->assertJsonPath('data.driver_id', $driver->id)
            ->assertJsonPath('data.vehicle_id', $sedan->id)
            ->assertJsonPath('data.dispatch_status', 'dispatched');

        $this->assertSame(Booking::CONFIRMED, $booking1->fresh()->status);
        $this->assertDatabaseHas('booking_status_histories', [
            'booking_id' => $booking1->id,
            'status' => Booking::CONFIRMED,
            'changed_by' => $admin->id,
        ]);

        // 2. Pre-flight conflict check detects ±45min overlap on bookingOverlap
        $this->actingAs($admin)
            ->postJson(route('admin.api.dispatch.check-conflicts', $bookingOverlap), [
                'driver_id' => $driver->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.eligible', true)
            ->assertJsonPath('data.conflict.booking_code', 'AH-DSP-001');

        // 3. Direct dispatch without override rejects overlapping slot
        $this->actingAs($admin)
            ->patchJson(route('admin.api.dispatch.update', $bookingOverlap), [
                'driver_id' => $driver->id,
                'dispatch_status' => 'dispatched',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('driver_id');

        // 4. Capacity mismatch rejects 6-passenger booking for 4-seat sedan
        $this->actingAs($admin)
            ->patchJson(route('admin.api.dispatch.update', $bookingLargeGroup), [
                'driver_id' => $driver->id,
                'dispatch_status' => 'dispatched',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('vehicle_id');

        // 5. Completing booking1 syncs main booking status to completed
        $this->actingAs($admin)
            ->patchJson(route('admin.api.dispatch.update', $booking1), [
                'dispatch_status' => 'completed',
            ])
            ->assertOk()
            ->assertJsonPath('data.dispatch_status', 'completed');

        $this->assertSame(Booking::COMPLETED, $booking1->fresh()->status);

        // 6. Query dispatch feed filtered by status
        $this->actingAs($admin)
            ->getJson(route('admin.api.dispatch.index', ['dispatch_status' => 'completed']))
            ->assertOk()
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.booking_code', 'AH-DSP-001');
    }
}
