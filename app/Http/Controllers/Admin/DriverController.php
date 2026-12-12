<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\Vehicle;
use App\Services\Drivers\DriverManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DriverController extends Controller
{
    public function __construct(private readonly DriverManagementService $driverService)
    {
    }

    public function index(Request $request): View
    {
        $allModels = Driver::query()
            ->with(['documents', 'activeAssignment.vehicle', 'bookings'])
            ->orderBy('name')
            ->get();

        $allDrivers = $allModels->map(fn (Driver $d): array => $this->driverService->serializeDriver($d));

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $compliance = trim((string) $request->query('compliance', ''));

        $filtered = $allDrivers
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
            'allDrivers' => $allDrivers->values(),
            'totalDrivers' => $allDrivers->count(),
            'activeDrivers' => $allDrivers->whereIn('status', [Driver::STATUS_ON_DUTY, Driver::STATUS_AVAILABLE])->count(),
            'expiringDocsCount' => $allDrivers->sum(fn (array $d): int => collect($d['documents'])->where('status', DriverDocument::STATUS_EXPIRING_SOON)->count()),
            'expiredDocsCount' => $allDrivers->sum(fn (array $d): int => collect($d['documents'])->where('status', DriverDocument::STATUS_EXPIRED)->count()),
            'statuses' => Driver::STATUSES,
            'complianceOptions' => [DriverDocument::STATUS_VERIFIED, DriverDocument::STATUS_EXPIRING_SOON, DriverDocument::STATUS_EXPIRED],
        ]);
    }

    public function create(): View
    {
        $nextNumber = Driver::count() + 101;

        return view('admin.drivers.create', [
            'driver' => [
                'id' => null,
                'code' => "DRV-{$nextNumber}",
                'name' => '',
                'email' => '',
                'phone' => '',
                'status' => Driver::STATUS_AVAILABLE,
                'license_number' => '',
                'license_expires_at' => now()->addYears(2)->format('Y-m-d'),
                'assigned_vehicle' => '',
                'languages' => 'Finnish, English',
                'emergency_contact' => '',
                'shift_zone' => 'Oulu City & Airport',
                'notes' => '',
            ],
            'vehicles' => Vehicle::query()->orderBy('name')->get(['id', 'name', 'registration_number', 'status']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:40', 'unique:drivers,code'],
            'email' => ['required', 'email', 'max:255', 'unique:drivers,email'],
            'phone' => ['required', 'string', 'max:40'],
            'license_number' => ['required', 'string', 'max:80', 'unique:drivers,license_number'],
            'license_expires_at' => ['required', 'date'],
            'status' => ['required', Rule::in(Driver::STATUSES)],
            'shift_zone' => ['nullable', 'string', 'max:255'],
            'languages' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $driver = $this->driverService->createDriver($data);

        return redirect()
            ->route('admin.drivers.show', $driver)
            ->with('success', "Driver profile created for {$driver->name}.");
    }

    public function show(Driver $driver): View
    {
        return view('admin.drivers.show', [
            'driver' => $this->driverService->serializeDriver($driver),
            'vehicles' => Vehicle::query()->orderBy('name')->get(['id', 'name', 'registration_number', 'status']),
        ]);
    }

    public function edit(Driver $driver): View
    {
        return view('admin.drivers.edit', [
            'driver' => $this->driverService->serializeDriver($driver),
            'vehicles' => Vehicle::query()->orderBy('name')->get(['id', 'name', 'registration_number', 'status']),
        ]);
    }

    public function update(Request $request, Driver $driver): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:40', Rule::unique('drivers', 'code')->ignore($driver->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('drivers', 'email')->ignore($driver->id)],
            'phone' => ['required', 'string', 'max:40'],
            'license_number' => ['required', 'string', 'max:80', Rule::unique('drivers', 'license_number')->ignore($driver->id)],
            'license_expires_at' => ['required', 'date'],
            'status' => ['required', Rule::in(Driver::STATUSES)],
            'shift_zone' => ['nullable', 'string', 'max:255'],
            'languages' => ['nullable', 'string', 'max:255'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $this->driverService->updateDriver($driver, $data);

        return redirect()
            ->route('admin.drivers.show', $updated)
            ->with('success', "Driver profile updated for {$updated->name}.");
    }

    public function destroy(Driver $driver): RedirectResponse
    {
        $name = $driver->name;
        $this->driverService->deleteDriver($driver);

        return redirect()
            ->route('admin.drivers.index')
            ->with('success', "Driver {$name} removed from roster.");
    }
}
