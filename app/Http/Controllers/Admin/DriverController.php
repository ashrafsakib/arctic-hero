<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Frontend UI shell controller for Phase 2 Task 2 (Driver management interface).
 * Serves realistic Oulu sample driver profiles and compliance documents until
 * Backend Task 3 (Driver & driver-document models/migrations) is merged.
 */
class DriverController extends Controller
{
    public function index(Request $request): View
    {
        $drivers = $this->sampleDrivers();

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $compliance = trim((string) $request->query('compliance', ''));

        $filtered = $drivers
            ->when($search !== '', function (Collection $items) use ($search): Collection {
                $needle = mb_strtolower($search);

                return $items->filter(fn (array $driver): bool => str_contains(mb_strtolower($driver['name']), $needle)
                    || str_contains(mb_strtolower($driver['code']), $needle)
                    || str_contains(mb_strtolower($driver['email']), $needle)
                    || str_contains(mb_strtolower($driver['license_number']), $needle));
            })
            ->when($status !== '', fn (Collection $items) => $items->where('status', $status))
            ->when($compliance !== '', fn (Collection $items) => $items->where('compliance_status', $compliance))
            ->values();

        return view('admin.drivers.index', [
            'drivers' => $filtered,
            'allDrivers' => $drivers->values(),
            'totalDrivers' => $drivers->count(),
            'activeDrivers' => $drivers->whereIn('status', ['on_duty', 'available'])->count(),
            'expiringDocsCount' => $drivers->sum(fn (array $d): int => collect($d['documents'])->where('status', 'expiring_soon')->count()),
            'expiredDocsCount' => $drivers->sum(fn (array $d): int => collect($d['documents'])->where('status', 'expired')->count()),
            'statuses' => ['on_duty', 'available', 'off_duty', 'inactive'],
            'complianceOptions' => ['verified', 'expiring_soon', 'expired'],
        ]);
    }

    public function create(): View
    {
        return view('admin.drivers.create', [
            'driver' => $this->emptyDriver(),
            'vehicles' => $this->availableVehicles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'license_number' => ['required', 'string', 'max:80'],
            'license_expires_at' => ['required', 'date'],
            'status' => ['required', 'in:on_duty,available,off_duty,inactive'],
        ]);

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', "Driver profile for {$data['name']} validated in UI preview mode (ready for backend persistence).");
    }

    public function show(int $driver): View
    {
        $record = $this->sampleDrivers()->firstWhere('id', $driver);
        abort_if($record === null, 404);

        return view('admin.drivers.show', [
            'driver' => $record,
            'vehicles' => $this->availableVehicles(),
        ]);
    }

    public function edit(int $driver): View
    {
        $record = $this->sampleDrivers()->firstWhere('id', $driver);
        abort_if($record === null, 404);

        return view('admin.drivers.edit', [
            'driver' => $record,
            'vehicles' => $this->availableVehicles(),
        ]);
    }

    public function update(Request $request, int $driver): RedirectResponse
    {
        $record = $this->sampleDrivers()->firstWhere('id', $driver);
        abort_if($record === null, 404);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'license_number' => ['required', 'string', 'max:80'],
            'license_expires_at' => ['required', 'date'],
            'status' => ['required', 'in:on_duty,available,off_duty,inactive'],
        ]);

        return redirect()
            ->route('admin.drivers.show', $driver)
            ->with('success', "Changes for {$data['name']} validated in UI preview mode (ready for backend persistence).");
    }

    private function availableVehicles(): Collection
    {
        if (! Schema::hasTable('vehicles')) {
            return collect();
        }

        return Vehicle::query()
            ->orderBy('name')
            ->get(['id', 'name', 'registration_number', 'status']);
    }

    private function emptyDriver(): array
    {
        return [
            'id' => null,
            'code' => 'DRV-105',
            'name' => '',
            'email' => '',
            'phone' => '',
            'status' => 'available',
            'license_number' => '',
            'license_expires_at' => now()->addYears(2)->format('Y-m-d'),
            'assigned_vehicle' => '',
            'languages' => 'Finnish, English',
            'emergency_contact' => '',
            'shift_zone' => 'Oulu City & Airport',
            'notes' => '',
        ];
    }

    private function sampleDrivers(): Collection
    {
        return collect([
            [
                'id' => 1,
                'code' => 'DRV-101',
                'name' => 'Mikko Virtanen',
                'email' => 'mikko.virtanen@arctichero.fi',
                'phone' => '+358 40 512 8801',
                'status' => 'on_duty',
                'compliance_status' => 'expiring_soon',
                'license_number' => 'FI-OUL-88412',
                'license_expires_at' => '2028-06-15',
                'assigned_vehicle' => 'Arctic Sedan 01 (ABC-123)',
                'shift_zone' => 'Oulu Airport & City Centre',
                'languages' => 'Finnish, English, Swedish',
                'emergency_contact' => 'Tiina Virtanen · +358 40 512 8899',
                'rating' => 4.9,
                'completed_trips' => 412,
                'on_time_rate' => 98,
                'joined_at' => '2025-03-14',
                'notes' => 'Winter ice-driving specialist; preferred for VIP airport transfers.',
                'documents' => [
                    ['id' => 11, 'type' => 'Taxi Driver Permit', 'number' => 'TDP-9021', 'status' => 'verified', 'issued_at' => '2023-06-15', 'expires_at' => '2028-06-15', 'file_name' => 'mikko-tdp-9021.pdf'],
                    ['id' => 12, 'type' => 'Winter Driving Certificate', 'number' => 'WDC-4410', 'status' => 'verified', 'issued_at' => '2025-11-30', 'expires_at' => '2027-11-30', 'file_name' => 'mikko-winter-cert.pdf'],
                    ['id' => 13, 'type' => 'Medical Clearance', 'number' => 'MED-3319', 'status' => 'expiring_soon', 'issued_at' => '2025-01-12', 'expires_at' => '2027-01-12', 'file_name' => 'mikko-medical-2025.pdf'],
                ],
                'recent_trips' => [
                    ['code' => 'AH-2026-1042', 'date' => '2026-12-10 09:30', 'route' => 'Oulu Market Square → Oulu Airport (OUL)', 'status' => 'confirmed', 'fare' => 39.50],
                    ['code' => 'AH-2026-1035', 'date' => '2026-12-09 17:15', 'route' => 'Nallikari Lighthouse → Oulu Railway Station', 'status' => 'completed', 'fare' => 24.00],
                ],
            ],
            [
                'id' => 2,
                'code' => 'DRV-102',
                'name' => 'Sanna Korhonen',
                'email' => 'sanna.korhonen@arctichero.fi',
                'phone' => '+358 40 734 2219',
                'status' => 'available',
                'compliance_status' => 'verified',
                'license_number' => 'FI-OUL-73920',
                'license_expires_at' => '2027-09-01',
                'assigned_vehicle' => 'Polar Van 04 (XYZ-456)',
                'shift_zone' => 'Coastal Tours & Nallikari',
                'languages' => 'Finnish, English, German',
                'emergency_contact' => 'Pekka Korhonen · +358 40 734 2200',
                'rating' => 4.8,
                'completed_trips' => 328,
                'on_time_rate' => 97,
                'joined_at' => '2025-05-02',
                'notes' => 'Multi-stop tourist itinerary guide; 8-passenger van certified.',
                'documents' => [
                    ['id' => 21, 'type' => 'Taxi Driver Permit', 'number' => 'TDP-8814', 'status' => 'verified', 'issued_at' => '2024-09-01', 'expires_at' => '2027-09-01', 'file_name' => 'sanna-tdp-8814.pdf'],
                    ['id' => 22, 'type' => 'First Aid & Tourist Safety', 'number' => 'FAS-1192', 'status' => 'verified', 'issued_at' => '2025-08-20', 'expires_at' => '2027-08-20', 'file_name' => 'sanna-first-aid.pdf'],
                    ['id' => 23, 'type' => 'Background Check', 'number' => 'BGC-5104', 'status' => 'verified', 'issued_at' => '2025-04-28', 'expires_at' => '2028-04-28', 'file_name' => 'sanna-background.pdf'],
                ],
                'recent_trips' => [
                    ['code' => 'AH-2026-1039', 'date' => '2026-12-10 11:00', 'route' => 'Oulu Airport → Nallikari Holiday Village', 'status' => 'confirmed', 'fare' => 44.00],
                    ['code' => 'AH-2026-1028', 'date' => '2026-12-08 14:20', 'route' => 'Pikisaari → University of Oulu', 'status' => 'completed', 'fare' => 21.50],
                ],
            ],
            [
                'id' => 3,
                'code' => 'DRV-103',
                'name' => 'Juha Laine',
                'email' => 'juha.laine@arctichero.fi',
                'phone' => '+358 44 902 1140',
                'status' => 'inactive',
                'compliance_status' => 'expired',
                'license_number' => 'FI-OUL-61205',
                'license_expires_at' => '2026-12-01',
                'assigned_vehicle' => null,
                'shift_zone' => 'Oulu South & Kempele',
                'languages' => 'Finnish, English',
                'emergency_contact' => 'Katri Laine · +358 44 902 1101',
                'rating' => 4.7,
                'completed_trips' => 189,
                'on_time_rate' => 94,
                'joined_at' => '2025-08-19',
                'notes' => 'Temporarily paused from dispatch pending Taxi Driver Permit renewal upload.',
                'documents' => [
                    ['id' => 31, 'type' => 'Taxi Driver Permit', 'number' => 'TDP-6012', 'status' => 'expired', 'issued_at' => '2021-12-01', 'expires_at' => '2026-12-01', 'file_name' => 'juha-tdp-6012.pdf'],
                    ['id' => 32, 'type' => 'Background Check', 'number' => 'BGC-2019', 'status' => 'verified', 'issued_at' => '2025-05-01', 'expires_at' => '2027-05-01', 'file_name' => 'juha-background.pdf'],
                ],
                'recent_trips' => [
                    ['code' => 'AH-2026-0984', 'date' => '2026-11-29 19:45', 'route' => 'Oulu Railway Station → Kempele Zeppelin', 'status' => 'completed', 'fare' => 28.50],
                ],
            ],
            [
                'id' => 4,
                'code' => 'DRV-104',
                'name' => 'Aino Mäkinen',
                'email' => 'aino.makinen@arctichero.fi',
                'phone' => '+358 50 441 7762',
                'status' => 'off_duty',
                'compliance_status' => 'verified',
                'license_number' => 'FI-OUL-94501',
                'license_expires_at' => '2029-02-10',
                'assigned_vehicle' => 'Aurora Electric 02 (EV-202)',
                'shift_zone' => 'City Centre & University',
                'languages' => 'Finnish, English, French',
                'emergency_contact' => 'Olli Mäkinen · +358 50 441 7700',
                'rating' => 5.0,
                'completed_trips' => 264,
                'on_time_rate' => 99,
                'joined_at' => '2025-06-11',
                'notes' => 'Zero-emission EV fleet operator; night-shift rotation.',
                'documents' => [
                    ['id' => 41, 'type' => 'Taxi Driver Permit', 'number' => 'TDP-9450', 'status' => 'verified', 'issued_at' => '2024-02-10', 'expires_at' => '2029-02-10', 'file_name' => 'aino-tdp-9450.pdf'],
                    ['id' => 42, 'type' => 'Winter Driving Certificate', 'number' => 'WDC-5218', 'status' => 'verified', 'issued_at' => '2025-11-12', 'expires_at' => '2027-11-12', 'file_name' => 'aino-winter-cert.pdf'],
                ],
                'recent_trips' => [
                    ['code' => 'AH-2026-1033', 'date' => '2026-12-09 22:10', 'route' => 'Oulu Airport → Radisson Blu Oulu', 'status' => 'completed', 'fare' => 37.00],
                ],
            ],
        ]);
    }
}
