<?php

namespace App\Http\Controllers\Driver;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\CustomerRideAlert;
use App\Services\Drivers\DriverManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class DriverPortalController extends Controller
{
    private const ALLOWED_TRANSITIONS = [
        'dispatched' => ['en_route', 'arrived', 'completed'],
        'en_route' => ['arrived', 'completed'],
        'arrived' => ['completed'],
    ];

    public function __construct(private readonly DriverManagementService $driverService)
    {
    }

    public function index(Request $request): View
    {
        $driver = $this->resolveDriverForUser($request->user());

        $todayRides = collect();
        $upcomingRides = collect();
        $completedCount = 0;
        $assignedVehicle = null;
        $documents = collect();
        $complianceAlerts = collect();

        if ($driver) {
            $driver->load(['documents', 'activeAssignment.vehicle.vehicleType']);
            $assignedVehicle = $driver->activeAssignment?->vehicle;
            $documents = $driver->documents->sortBy('expires_at')->values();
            $complianceAlerts = $documents->filter(
                fn (DriverDocument $doc): bool => in_array($doc->effective_status, [DriverDocument::STATUS_EXPIRED, DriverDocument::STATUS_EXPIRING_SOON], true)
            )->values();

            $activeRides = Booking::query()
                ->with(['customer', 'vehicleType', 'vehicle'])
                ->where('driver_id', $driver->id)
                ->whereNotIn('status', [Booking::CANCELLED, Booking::REJECTED])
                ->whereNotIn('dispatch_status', ['cancelled'])
                ->orderBy('booking_date')
                ->orderBy('booking_time')
                ->get();

            $todayDate = today()->toDateString();
            $todayRides = $activeRides
                ->filter(fn (Booking $b): bool => $b->booking_date?->toDateString() === $todayDate && $b->dispatch_status !== 'completed')
                ->values();

            $upcomingRides = $activeRides
                ->filter(fn (Booking $b): bool => ($b->booking_date?->toDateString() ?? '') > $todayDate && $b->dispatch_status !== 'completed')
                ->take(10)
                ->values();

            $completedCount = Booking::query()
                ->where('driver_id', $driver->id)
                ->where(fn ($q) => $q->where('status', Booking::COMPLETED)->orWhere('dispatch_status', 'completed'))
                ->count();
        }

        return view('driver.dashboard', [
            'driver' => $driver,
            'assignedVehicle' => $assignedVehicle,
            'documents' => $documents,
            'complianceAlerts' => $complianceAlerts,
            'todayRides' => $todayRides,
            'upcomingRides' => $upcomingRides,
            'completedCount' => $completedCount,
        ]);
    }

    public function updateAvailability(Request $request): RedirectResponse
    {
        $driver = $this->resolveDriverForUser($request->user());
        abort_if($driver === null, 404, 'No driver roster profile is linked to this account.');

        $data = $request->validate([
            'status' => ['required', Rule::in([Driver::STATUS_ON_DUTY, Driver::STATUS_AVAILABLE, Driver::STATUS_OFF_DUTY])],
        ]);

        $this->driverService->updateStatus($driver, $data['status']);

        return redirect()
            ->route('driver.dashboard')
            ->with('success', 'Shift availability updated to '.\Illuminate\Support\Str::headline($data['status']).'.');
    }

    public function updateTripStatus(Request $request, Booking $booking): RedirectResponse
    {
        $driver = $this->resolveDriverForUser($request->user());
        abort_if($driver === null || (int) $booking->driver_id !== (int) $driver->id, 403, 'You are not assigned to this booking.');

        $data = $request->validate([
            'dispatch_status' => ['required', Rule::in(['en_route', 'arrived', 'completed'])],
            'driver_note' => ['nullable', 'string', 'max:500'],
        ]);

        $current = $booking->dispatch_status ?: 'dispatched';
        $next = $data['dispatch_status'];
        $allowed = self::ALLOWED_TRANSITIONS[$current] ?? ['en_route', 'arrived', 'completed'];

        if (! in_array($next, $allowed, true)) {
            return redirect()
                ->route('driver.dashboard')
                ->withErrors(['dispatch_status' => "Cannot transition trip from {$current} to {$next}."]);
        }

        $updated = DB::transaction(function () use ($booking, $driver, $next, $data, $request): Booking {
            $nextBookingStatus = $next === 'completed' ? Booking::COMPLETED : Booking::CONFIRMED;

            $booking->update([
                'dispatch_status' => $next,
                'status' => $nextBookingStatus,
                'dispatch_notes' => ! empty($data['driver_note'])
                    ? trim(($booking->dispatch_notes ? $booking->dispatch_notes."\n" : '')."[Driver] {$data['driver_note']}")
                    : $booking->dispatch_notes,
            ]);

            $booking->statusHistories()->create([
                'status' => $nextBookingStatus,
                'changed_by' => $request->user()->id,
                'notes' => "Driver {$driver->name} updated trip status to {$next}.".(! empty($data['driver_note']) ? " Note: {$data['driver_note']}" : ''),
                'created_at' => now(),
            ]);

            return $booking->fresh(['customer', 'driver', 'vehicle']);
        });

        $this->notifyCustomerOfProgress($updated, $next);

        return redirect()
            ->route('driver.dashboard')
            ->with('success', "Trip {$updated->booking_code} marked as ".\Illuminate\Support\Str::headline($next).'.');
    }

    private function resolveDriverForUser(User $user): ?Driver
    {
        $driver = Driver::query()
            ->where('user_id', $user->id)
            ->orWhere('email', $user->email)
            ->first();

        if ($driver && $driver->user_id === null) {
            $driver->update(['user_id' => $user->id]);
        }

        return $driver;
    }

    private function notifyCustomerOfProgress(Booking $booking, string $stage): void
    {
        $customer = $booking->customer;
        $driver = $booking->driver;
        if (! $customer || ! $driver) {
            return;
        }

        $prefs = NotificationPreference::forUser($customer);
        if (! $prefs->driver_assigned_alert) {
            return;
        }

        $vehicleLabel = $booking->vehicle
            ? " ({$booking->vehicle->name} · {$booking->vehicle->registration_number})"
            : '';

        [$title, $body] = match ($stage) {
            'en_route' => [
                "Driver en route for {$booking->booking_code}",
                "{$driver->name}{$vehicleLabel} is on the way to {$booking->pickup_address}.",
            ],
            'arrived' => [
                "Driver arrived at pickup · {$booking->booking_code}",
                "{$driver->name}{$vehicleLabel} has arrived at {$booking->pickup_address}.",
            ],
            default => [
                "Trip completed · {$booking->booking_code}",
                "Your Arctic Hero journey to {$booking->destination_address} is complete. Thank you for riding with us!",
            ],
        };

        try {
            $customer->notify(new CustomerRideAlert([
                'title' => $title,
                'body' => $body,
                'category' => 'dispatch',
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'action_url' => route('bookings.show', $booking),
                'action_label' => 'View trip details',
            ]));
        } catch (Throwable $exception) {
            Log::warning('Failed to notify customer of driver trip progress.', [
                'booking_id' => $booking->id,
                'stage' => $stage,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
