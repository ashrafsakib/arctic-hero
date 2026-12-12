<?php

namespace App\Services\Fleet;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleMaintenanceLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FleetOperationsService
{
    public function assignDriver(
        Vehicle $vehicle,
        Driver $driver,
        string $shiftWindow,
        ?string $notes = null,
        ?User $actor = null
    ): VehicleAssignment {
        if ($vehicle->status !== 'active') {
            throw ValidationException::withMessages([
                'vehicle_id' => "Vehicle {$vehicle->name} is currently {$vehicle->status} and cannot receive a driver assignment.",
            ]);
        }

        $driver->loadMissing('documents');
        if (! $driver->isDispatchEligible()) {
            throw ValidationException::withMessages([
                'driver_id' => "Driver {$driver->name} is not dispatch-eligible (expired permit or inactive status).",
            ]);
        }

        return DB::transaction(function () use ($vehicle, $driver, $shiftWindow, $notes, $actor): VehicleAssignment {
            // Close any active assignment currently on this vehicle
            VehicleAssignment::query()
                ->where('vehicle_id', $vehicle->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'ends_at' => now()]);

            // Close any active assignment currently held by this driver on another vehicle
            VehicleAssignment::query()
                ->where('driver_id', $driver->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'ends_at' => now()]);

            return VehicleAssignment::create([
                'vehicle_id' => $vehicle->id,
                'driver_id' => $driver->id,
                'shift_window' => $shiftWindow,
                'starts_at' => now(),
                'is_active' => true,
                'notes' => $notes,
                'assigned_by' => $actor?->id,
            ])->load(['vehicle', 'driver']);
        });
    }

    public function unassignVehicle(Vehicle $vehicle): int
    {
        return VehicleAssignment::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('is_active', true)
            ->update(['is_active' => false, 'ends_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function scheduleMaintenance(Vehicle $vehicle, array $data, ?User $actor = null): VehicleMaintenanceLog
    {
        $holdImmediately = (bool) ($data['hold_immediately'] ?? false);
        $status = $holdImmediately
            ? VehicleMaintenanceLog::STATUS_IN_PROGRESS
            : (string) ($data['status'] ?? VehicleMaintenanceLog::STATUS_SCHEDULED);

        return DB::transaction(function () use ($vehicle, $data, $status, $actor): VehicleMaintenanceLog {
            $log = VehicleMaintenanceLog::create([
                'vehicle_id' => $vehicle->id,
                'service_type' => trim((string) $data['service_type']),
                'priority' => (string) ($data['priority'] ?? 'moderate'),
                'scheduled_date' => $data['scheduled_date'],
                'workshop' => trim((string) $data['workshop']),
                'odometer_km' => $data['odometer_km'] ?? $vehicle->odometer_km,
                'estimated_cost' => (float) ($data['estimated_cost'] ?? 0),
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'logged_by' => $actor?->id,
            ]);

            if ($status === VehicleMaintenanceLog::STATUS_IN_PROGRESS) {
                $this->placeVehicleInMaintenance($vehicle);
            }

            return $log->load('vehicle');
        });
    }

    public function updateMaintenanceStatus(
        VehicleMaintenanceLog $log,
        string $nextStatus,
        ?float $actualCost = null
    ): VehicleMaintenanceLog {
        return DB::transaction(function () use ($log, $nextStatus, $actualCost): VehicleMaintenanceLog {
            $updates = ['status' => $nextStatus];

            if ($nextStatus === VehicleMaintenanceLog::STATUS_COMPLETED) {
                $updates['completed_date'] = today()->toDateString();
                if ($actualCost !== null) {
                    $updates['actual_cost'] = $actualCost;
                }
            }

            $log->update($updates);
            $vehicle = $log->vehicle()->first();

            if ($vehicle) {
                if ($nextStatus === VehicleMaintenanceLog::STATUS_IN_PROGRESS) {
                    $this->placeVehicleInMaintenance($vehicle);
                } elseif ($nextStatus === VehicleMaintenanceLog::STATUS_COMPLETED) {
                    $stillInProgress = VehicleMaintenanceLog::query()
                        ->where('vehicle_id', $vehicle->id)
                        ->where('status', VehicleMaintenanceLog::STATUS_IN_PROGRESS)
                        ->exists();

                    if (! $stillInProgress && $vehicle->status === 'maintenance') {
                        $vehicle->update(['status' => 'active']);
                    }
                }
            }

            return $log->fresh('vehicle');
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeFleetVehicle(Vehicle $vehicle): array
    {
        $vehicle->loadMissing(['vehicleType', 'activeAssignment.driver']);
        $assignment = $vehicle->activeAssignment;
        $driver = $assignment?->driver;

        $tripsToday = array_key_exists('trips_today_count', $vehicle->getAttributes())
            ? (int) $vehicle->getAttribute('trips_today_count')
            : Booking::query()
                ->where('vehicle_id', $vehicle->id)
                ->whereDate('booking_date', today())
                ->whereNotIn('status', [Booking::CANCELLED, Booking::REJECTED])
                ->count();

        return [
            'id' => $vehicle->id,
            'name' => $vehicle->name,
            'registration_number' => $vehicle->registration_number,
            'vehicle_type' => $vehicle->vehicleType?->name ?? 'Standard Taxi',
            'capacity' => ($vehicle->vehicleType?->passenger_capacity ?? 4).' pax · '.($vehicle->vehicleType?->luggage_capacity ?? 3).' bags',
            'brand_model' => trim(($vehicle->brand ?? '').' '.($vehicle->model ?? '')) ?: 'Arctic Fleet Unit',
            'status' => $vehicle->status,
            'driver_id' => $driver?->id,
            'driver_name' => $driver?->name,
            'driver_code' => $driver?->code,
            'shift_window' => $assignment?->shift_window,
            'odometer_km' => (int) ($vehicle->odometer_km ?? 0),
            'next_service_km' => (int) ($vehicle->next_service_km ?? max(15000, ((int) $vehicle->odometer_km) + 10000)),
            'next_service_date' => $vehicle->next_service_date?->toDateString() ?? today()->addDays(30)->toDateString(),
            'winter_tires' => $vehicle->winter_tires ?: 'Studded Nordic Winter Kit',
            'utilization_pct' => $vehicle->status === 'active' ? min(100, $driver ? max(45, $tripsToday * 14) : 10) : 0,
            'trips_today' => $tripsToday,
            'show_url' => route('admin.vehicles.show', $vehicle),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeMaintenanceLog(VehicleMaintenanceLog $log): array
    {
        $log->loadMissing('vehicle');

        return [
            'id' => $log->id,
            'vehicle_id' => $log->vehicle_id,
            'vehicle_name' => $log->vehicle?->name ?? 'Unknown Vehicle',
            'registration' => $log->vehicle?->registration_number ?? '—',
            'service_type' => $log->service_type,
            'priority' => $log->priority,
            'scheduled_date' => $log->scheduled_date?->toDateString(),
            'completed_date' => $log->completed_date?->toDateString(),
            'workshop' => $log->workshop,
            'estimated_cost' => (float) $log->estimated_cost,
            'actual_cost' => $log->actual_cost !== null ? (float) $log->actual_cost : null,
            'status' => $log->status,
            'notes' => $log->notes ?: '',
        ];
    }

    private function placeVehicleInMaintenance(Vehicle $vehicle): void
    {
        $vehicle->update(['status' => 'maintenance']);
        $this->unassignVehicle($vehicle);
    }
}
