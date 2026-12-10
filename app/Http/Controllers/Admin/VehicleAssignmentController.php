<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Frontend UI controller for Phase 2 Task 3 (Vehicle management and assignment interface).
 * Combines live Vehicle records (when present) with Phase 2 sample driver pairings and
 * maintenance logs until Backend Task 4 tables/APIs are merged.
 */
class VehicleAssignmentController extends Controller
{
    public function index(): View
    {
        $fleet = $this->buildFleetRecords();
        $drivers = $this->sampleDrivers();
        $maintenanceLogs = $this->sampleMaintenanceLogs($fleet);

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

    private function buildFleetRecords(): Collection
    {
        $overlays = [
            0 => [
                'driver_id' => 1,
                'driver_name' => 'Mikko Virtanen',
                'driver_code' => 'DRV-101',
                'shift_window' => 'Morning (06:00–14:00)',
                'odometer_km' => 64280,
                'next_service_km' => 70000,
                'next_service_date' => '2027-01-18',
                'winter_tires' => 'Studded Nokian Hakkapeliitta 10',
                'utilization_pct' => 84,
                'trips_today' => 9,
            ],
            1 => [
                'driver_id' => 2,
                'driver_name' => 'Sanna Korhonen',
                'driver_code' => 'DRV-102',
                'shift_window' => 'Day (10:00–18:00)',
                'odometer_km' => 48910,
                'next_service_km' => 50000,
                'next_service_date' => '2026-12-16',
                'winter_tires' => 'Studded Continental IceContact 3',
                'utilization_pct' => 76,
                'trips_today' => 7,
            ],
            2 => [
                'driver_id' => 4,
                'driver_name' => 'Aino Mäkinen',
                'driver_code' => 'DRV-104',
                'shift_window' => 'Night (22:00–06:00)',
                'odometer_km' => 29450,
                'next_service_km' => 40000,
                'next_service_date' => '2027-02-22',
                'winter_tires' => 'Nordic Friction Michelin X-Ice',
                'utilization_pct' => 68,
                'trips_today' => 6,
            ],
            3 => [
                'driver_id' => null,
                'driver_name' => null,
                'driver_code' => null,
                'shift_window' => null,
                'odometer_km' => 91300,
                'next_service_km' => 90000,
                'next_service_date' => '2026-12-11',
                'winter_tires' => 'Studded Nokian Hakkapeliitta C4',
                'utilization_pct' => 22,
                'trips_today' => 0,
            ],
        ];

        if (Schema::hasTable('vehicles')) {
            $liveVehicles = Vehicle::query()->with('vehicleType')->orderBy('name')->get();
            if ($liveVehicles->isNotEmpty()) {
                return $liveVehicles->values()->map(function (Vehicle $vehicle, int $index) use ($overlays): array {
                    $overlay = $overlays[$index % count($overlays)];
                    $isMaintenance = $vehicle->status === 'maintenance';

                    return [
                        'id' => $vehicle->id,
                        'name' => $vehicle->name,
                        'registration_number' => $vehicle->registration_number,
                        'vehicle_type' => $vehicle->vehicleType?->name ?? 'Standard Taxi',
                        'capacity' => ($vehicle->vehicleType?->passenger_capacity ?? 4) . ' pax · ' . ($vehicle->vehicleType?->luggage_capacity ?? 3) . ' bags',
                        'brand_model' => trim(($vehicle->brand ?? '') . ' ' . ($vehicle->model ?? '')) ?: 'Arctic Fleet Unit',
                        'status' => $vehicle->status,
                        'driver_id' => $isMaintenance ? null : $overlay['driver_id'],
                        'driver_name' => $isMaintenance ? null : $overlay['driver_name'],
                        'driver_code' => $isMaintenance ? null : $overlay['driver_code'],
                        'shift_window' => $isMaintenance ? null : $overlay['shift_window'],
                        'odometer_km' => $overlay['odometer_km'],
                        'next_service_km' => $overlay['next_service_km'],
                        'next_service_date' => $overlay['next_service_date'],
                        'winter_tires' => $overlay['winter_tires'],
                        'utilization_pct' => $isMaintenance ? 0 : $overlay['utilization_pct'],
                        'trips_today' => $isMaintenance ? 0 : $overlay['trips_today'],
                        'show_url' => route('admin.vehicles.show', $vehicle),
                    ];
                });
            }
        }

        return collect([
            [
                'id' => 1,
                'name' => 'Arctic Sedan 01',
                'registration_number' => 'ABC-123',
                'vehicle_type' => 'Standard Taxi',
                'capacity' => '4 pax · 3 bags',
                'brand_model' => 'Toyota Corolla Touring Hybrid',
                'status' => 'active',
                ...$overlays[0],
                'show_url' => route('admin.vehicles.index'),
            ],
            [
                'id' => 2,
                'name' => 'Polar Van 04',
                'registration_number' => 'XYZ-456',
                'vehicle_type' => 'Group Van',
                'capacity' => '8 pax · 8 bags',
                'brand_model' => 'Mercedes-Benz Vito Tourer 4MATIC',
                'status' => 'active',
                ...$overlays[1],
                'show_url' => route('admin.vehicles.index'),
            ],
            [
                'id' => 3,
                'name' => 'Aurora Electric 02',
                'registration_number' => 'EV-202',
                'vehicle_type' => 'Executive EV',
                'capacity' => '4 pax · 4 bags',
                'brand_model' => 'Škoda Enyaq iV 80x AWD',
                'status' => 'active',
                ...$overlays[2],
                'show_url' => route('admin.vehicles.index'),
            ],
            [
                'id' => 4,
                'name' => 'Nordic Shuttle 07',
                'registration_number' => 'OUL-707',
                'vehicle_type' => 'Airport Shuttle',
                'capacity' => '8 pax · 10 bags',
                'brand_model' => 'Volkswagen Caravelle 4Motion',
                'status' => 'maintenance',
                ...$overlays[3],
                'show_url' => route('admin.vehicles.index'),
            ],
        ]);
    }

    private function sampleDrivers(): Collection
    {
        return collect([
            ['id' => 1, 'code' => 'DRV-101', 'name' => 'Mikko Virtanen', 'status' => 'on_duty', 'compliance' => 'expiring_soon'],
            ['id' => 2, 'code' => 'DRV-102', 'name' => 'Sanna Korhonen', 'status' => 'available', 'compliance' => 'verified'],
            ['id' => 3, 'code' => 'DRV-103', 'name' => 'Juha Laine', 'status' => 'inactive', 'compliance' => 'expired'],
            ['id' => 4, 'code' => 'DRV-104', 'name' => 'Aino Mäkinen', 'status' => 'off_duty', 'compliance' => 'verified'],
        ]);
    }

    private function sampleMaintenanceLogs(Collection $fleet): Collection
    {
        $v0 = $fleet->get(0);
        $v1 = $fleet->get(1) ?? $v0;
        $v2 = $fleet->get(2) ?? $v0;
        $v3 = $fleet->get(3) ?? $v0;

        return collect([
            [
                'id' => 501,
                'vehicle_id' => $v3['id'],
                'vehicle_name' => $v3['name'],
                'registration' => $v3['registration_number'],
                'service_type' => '90,000 km Winter Brake & Suspension Service',
                'priority' => 'high',
                'scheduled_date' => '2026-12-10',
                'workshop' => 'Oulu AutoHuolto Limingantulli',
                'estimated_cost' => 640.00,
                'status' => 'in_progress',
                'notes' => 'Front pads, fluid flush, and auxiliary cabin heater inspection.',
            ],
            [
                'id' => 502,
                'vehicle_id' => $v1['id'],
                'vehicle_name' => $v1['name'],
                'registration' => $v1['registration_number'],
                'service_type' => '50,000 km Periodic Inspection & Stud Check',
                'priority' => 'moderate',
                'scheduled_date' => '2026-12-16',
                'workshop' => 'Veho Oulu Commercial Service',
                'estimated_cost' => 390.00,
                'status' => 'scheduled',
                'notes' => 'Verify studded tire tread depth before peak Christmas airport transfers.',
            ],
            [
                'id' => 503,
                'vehicle_id' => $v0['id'],
                'vehicle_name' => $v0['name'],
                'registration' => $v0['registration_number'],
                'service_type' => 'Sub-Zero Battery & Windshield Heater Check',
                'priority' => 'low',
                'scheduled_date' => '2026-12-03',
                'workshop' => 'Oulu AutoHuolto Limingantulli',
                'estimated_cost' => 145.00,
                'status' => 'completed',
                'notes' => '12V auxiliary battery tested at 96% cold-crank health.',
            ],
            [
                'id' => 504,
                'vehicle_id' => $v2['id'],
                'vehicle_name' => $v2['name'],
                'registration' => $v2['registration_number'],
                'service_type' => 'EV Heat Pump & Fast-Charge Diagnostics',
                'priority' => 'moderate',
                'scheduled_date' => '2026-12-09',
                'workshop' => 'Wetteri Oulu EV Centre',
                'estimated_cost' => 210.00,
                'status' => 'overdue',
                'notes' => 'Awaiting rescheduled night bay slot; vehicle cleared for short city shifts.',
            ],
        ]);
    }
}
