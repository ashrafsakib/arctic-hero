<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\VehicleMaintenanceLog;
use App\Services\Fleet\FleetOperationsService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class VehicleAssignmentController extends Controller
{
    public function __construct(private readonly FleetOperationsService $fleetService)
    {
    }

    public function index(): View
    {
        $liveVehicles = Vehicle::query()
            ->with(['vehicleType', 'activeAssignment.driver'])
            ->withCount([
                'bookings as trips_today_count' => fn ($q) => $q
                    ->whereDate('booking_date', today())
                    ->whereNotIn('status', [\App\Models\Booking::CANCELLED, \App\Models\Booking::REJECTED]),
            ])
            ->orderBy('name')
            ->get();

        $fleet = $liveVehicles->isNotEmpty()
            ? $liveVehicles->map(fn (Vehicle $v): array => $this->fleetService->serializeFleetVehicle($v))
            : $this->emptyDbPreviewFleet();

        $liveDrivers = Driver::query()->with('documents')->orderBy('name')->get();
        $drivers = $liveDrivers->isNotEmpty()
            ? $liveDrivers->map(fn (Driver $d): array => [
                'id' => $d->id,
                'code' => $d->code,
                'name' => $d->name,
                'status' => $d->status,
                'compliance' => $d->compliance_status,
            ])
            : $this->emptyDbPreviewDrivers();

        $liveLogs = VehicleMaintenanceLog::query()
            ->with('vehicle')
            ->orderByDesc('scheduled_date')
            ->orderByDesc('id')
            ->get();

        $maintenanceLogs = $liveLogs->isNotEmpty()
            ? $liveLogs->map(fn (VehicleMaintenanceLog $log): array => $this->fleetService->serializeMaintenanceLog($log))
            : collect();

        $totalVehicles = $fleet->count();
        $assignedCount = $fleet->filter(fn (array $v): bool => ! empty($v['driver_id']))->count();
        $unassignedCount = $fleet->filter(fn (array $v): bool => empty($v['driver_id']) && $v['status'] === 'active')->count();
        $maintenanceDueCount = $maintenanceLogs->whereIn('status', ['scheduled', 'in_progress', 'overdue'])->count();
        $readinessPercent = $totalVehicles > 0
            ? (int) round(($fleet->where('status', 'active')->count() / $totalVehicles) * 100)
            : 0;

        return view('admin.vehicles.assignments', [
            'fleet' => $fleet->values(),
            'drivers' => $drivers->values(),
            'maintenanceLogs' => $maintenanceLogs->values(),
            'totalVehicles' => $totalVehicles,
            'assignedCount' => $assignedCount,
            'unassignedCount' => $unassignedCount,
            'maintenanceDueCount' => $maintenanceDueCount,
            'readinessPercent' => $readinessPercent,
        ]);
    }

    private function emptyDbPreviewFleet(): Collection
    {
        return collect([
            [
                'id' => 1,
                'name' => 'Arctic Sedan 01',
                'registration_number' => 'ABC-123',
                'vehicle_type' => 'Standard Taxi',
                'capacity' => '4 pax · 3 bags',
                'brand_model' => 'Toyota Corolla Touring Hybrid',
                'status' => 'active',
                'driver_id' => null,
                'driver_name' => null,
                'driver_code' => null,
                'shift_window' => null,
                'odometer_km' => 64280,
                'next_service_km' => 70000,
                'next_service_date' => today()->addDays(25)->toDateString(),
                'winter_tires' => 'Studded Nokian Hakkapeliitta 10',
                'utilization_pct' => 10,
                'trips_today' => 0,
                'show_url' => route('admin.vehicles.index'),
            ],
        ]);
    }

    private function emptyDbPreviewDrivers(): Collection
    {
        return collect([
            ['id' => 1, 'code' => 'DRV-101', 'name' => 'Mikko Virtanen', 'status' => 'available', 'compliance' => 'verified'],
        ]);
    }
}
