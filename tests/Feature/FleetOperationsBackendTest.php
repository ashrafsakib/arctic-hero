<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleMaintenanceLog;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FleetOperationsBackendTest extends TestCase
{
    use RefreshDatabase;

    private function createVehicle(string $name, string $plate, string $status = 'active'): Vehicle
    {
        $type = VehicleType::firstOrCreate(
            ['name' => 'Standard Taxi'],
            [
                'description' => 'City & Airport',
                'passenger_capacity' => 4,
                'luggage_capacity' => 3,
                'base_fare' => 6.50,
                'per_km_rate' => 1.85,
                'per_minute_rate' => 0.35,
            ]
        );

        return Vehicle::create([
            'vehicle_type_id' => $type->id,
            'name' => $name,
            'registration_number' => $plate,
            'status' => $status,
        ]);
    }

    public function test_transactional_driver_assignment_transfers_and_enforces_compliance(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $v1 = $this->createVehicle('Arctic 01', 'OUL-101');
        $v2 = $this->createVehicle('Arctic 02', 'OUL-102');

        $eligible = Driver::create([
            'code' => 'DRV-501',
            'name' => 'Sanna Eligible',
            'email' => 'sanna.ok@arctichero.fi',
            'phone' => '+358 40 111 0001',
            'license_number' => 'FI-501',
            'license_expires_at' => today()->addYear(),
            'status' => Driver::STATUS_AVAILABLE,
        ]);

        $expired = Driver::create([
            'code' => 'DRV-502',
            'name' => 'Juha Expired',
            'email' => 'juha.exp@arctichero.fi',
            'phone' => '+358 40 111 0002',
            'license_number' => 'FI-502',
            'license_expires_at' => today()->subDays(2),
            'status' => Driver::STATUS_AVAILABLE,
        ]);

        // Expired driver is rejected
        $this->actingAs($admin)
            ->postJson(route('admin.api.vehicles.assignments.store', $v1), [
                'driver_id' => $expired->id,
                'shift_window' => 'Morning (06:00–14:00)',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('driver_id');

        // Assign eligible driver to v1
        $this->actingAs($admin)
            ->postJson(route('admin.api.vehicles.assignments.store', $v1), [
                'driver_id' => $eligible->id,
                'shift_window' => 'Morning (06:00–14:00)',
            ])
            ->assertCreated()
            ->assertJsonPath('data.vehicle.driver_id', $eligible->id);

        // Reassigning the same driver to v2 closes v1's active assignment automatically
        $this->actingAs($admin)
            ->postJson(route('admin.api.vehicles.assignments.store', $v2), [
                'driver_id' => $eligible->id,
                'shift_window' => 'Day (10:00–18:00)',
            ])
            ->assertCreated()
            ->assertJsonPath('data.vehicle.driver_id', $eligible->id);

        $this->assertSame(0, VehicleAssignment::where('vehicle_id', $v1->id)->where('is_active', true)->count());
        $this->assertSame(1, VehicleAssignment::where('vehicle_id', $v2->id)->where('is_active', true)->count());

        // Unassign v2
        $this->actingAs($admin)
            ->deleteJson(route('admin.api.vehicles.assignments.destroy', $v2))
            ->assertOk()
            ->assertJsonPath('data.unassigned', true);

        $this->assertSame(0, VehicleAssignment::where('vehicle_id', $v2->id)->where('is_active', true)->count());
    }

    public function test_maintenance_hold_clears_assignment_and_completion_restores_vehicle_active(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $vehicle = $this->createVehicle('Nordic Van 05', 'OUL-505');
        $driver = Driver::create([
            'code' => 'DRV-510',
            'name' => 'Mikko Shift',
            'email' => 'mikko.shift@arctichero.fi',
            'phone' => '+358 40 222 0010',
            'license_number' => 'FI-510',
            'license_expires_at' => today()->addYear(),
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        VehicleAssignment::create([
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'shift_window' => 'Day (10:00–18:00)',
            'is_active' => true,
        ]);

        // Schedule with immediate maintenance hold
        $resp = $this->actingAs($admin)
            ->postJson(route('admin.api.vehicles.maintenance.store', $vehicle), [
                'service_type' => 'Winter Brake Pad Replacement',
                'priority' => 'high',
                'scheduled_date' => today()->toDateString(),
                'workshop' => 'Oulu AutoHuolto',
                'estimated_cost' => 480.00,
                'hold_immediately' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.maintenance.status', VehicleMaintenanceLog::STATUS_IN_PROGRESS)
            ->assertJsonPath('data.vehicle.status', 'maintenance')
            ->assertJsonPath('data.vehicle.driver_id', null);

        $logId = $resp->json('data.maintenance.id');
        $this->assertSame('maintenance', $vehicle->fresh()->status);
        $this->assertSame(0, VehicleAssignment::where('vehicle_id', $vehicle->id)->where('is_active', true)->count());

        // Attempting to assign driver while in maintenance fails
        $this->actingAs($admin)
            ->postJson(route('admin.api.vehicles.assignments.store', $vehicle), [
                'driver_id' => $driver->id,
                'shift_window' => 'Evening (14:00–22:00)',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('vehicle_id');

        // Completing maintenance automatically restores vehicle to active
        $this->actingAs($admin)
            ->patchJson(route('admin.api.maintenance.update', $logId), [
                'status' => VehicleMaintenanceLog::STATUS_COMPLETED,
                'actual_cost' => 455.50,
            ])
            ->assertOk()
            ->assertJsonPath('data.maintenance.status', VehicleMaintenanceLog::STATUS_COMPLETED)
            ->assertJsonPath('data.vehicle.status', 'active');

        $this->assertSame('active', $vehicle->fresh()->status);
    }
}
