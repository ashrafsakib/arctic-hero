<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleMaintenanceLog;
use App\Services\Fleet\FleetOperationsService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FleetOperationsApiController extends Controller
{
    public function __construct(private readonly FleetOperationsService $fleetService)
    {
    }

    public function assign(Request $request, Vehicle $vehicle): JsonResponse
    {
        $data = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'shift_window' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $driver = Driver::query()->findOrFail($data['driver_id']);
        $assignment = $this->fleetService->assignDriver(
            $vehicle,
            $driver,
            $data['shift_window'],
            $data['notes'] ?? null,
            $request->user()
        );

        return ApiResponse::created([
            'assignment_id' => $assignment->id,
            'vehicle' => $this->fleetService->serializeFleetVehicle($vehicle->fresh()),
        ]);
    }

    public function unassign(Vehicle $vehicle): JsonResponse
    {
        $closed = $this->fleetService->unassignVehicle($vehicle);

        return ApiResponse::ok([
            'unassigned' => true,
            'closed_assignments' => $closed,
            'vehicle' => $this->fleetService->serializeFleetVehicle($vehicle->fresh()),
        ]);
    }

    public function storeMaintenance(Request $request, Vehicle $vehicle): JsonResponse
    {
        $data = $request->validate([
            'service_type' => ['required', 'string', 'max:255'],
            'priority' => ['nullable', Rule::in(['low', 'moderate', 'high'])],
            'scheduled_date' => ['required', 'date'],
            'workshop' => ['required', 'string', 'max:255'],
            'odometer_km' => ['nullable', 'integer', 'min:0'],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'hold_immediately' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in(VehicleMaintenanceLog::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $log = $this->fleetService->scheduleMaintenance($vehicle, $data, $request->user());

        return ApiResponse::created([
            'maintenance' => $this->fleetService->serializeMaintenanceLog($log),
            'vehicle' => $this->fleetService->serializeFleetVehicle($vehicle->fresh()),
        ]);
    }

    public function updateMaintenance(Request $request, VehicleMaintenanceLog $maintenanceLog): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(VehicleMaintenanceLog::STATUSES)],
            'actual_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $updated = $this->fleetService->updateMaintenanceStatus(
            $maintenanceLog,
            $data['status'],
            isset($data['actual_cost']) ? (float) $data['actual_cost'] : null
        );

        return ApiResponse::ok([
            'maintenance' => $this->fleetService->serializeMaintenanceLog($updated),
            'vehicle' => $this->fleetService->serializeFleetVehicle($updated->vehicle),
        ]);
    }
}
