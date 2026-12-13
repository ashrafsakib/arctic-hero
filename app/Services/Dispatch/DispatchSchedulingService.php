<?php

namespace App\Services\Dispatch;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Notifications\BookingReminderService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchSchedulingService
{
    public const STATUSES = ['unassigned', 'dispatched', 'en_route', 'arrived', 'completed', 'cancelled'];

    public function __construct(private readonly ?BookingReminderService $reminderService = null)
    {
    }

    public function findDriverConflict(Driver $driver, Booking $targetBooking): ?Booking
    {
        if (! $targetBooking->booking_date || ! $targetBooking->booking_time) {
            return null;
        }

        $bufferMinutes = (int) config('phase2.dispatch.conflict_buffer_minutes', 45);
        $targetMinutes = $this->timeToMinutes((string) $targetBooking->booking_time);

        $sameDayBookings = Booking::query()
            ->where('driver_id', $driver->id)
            ->where('id', '!=', $targetBooking->id)
            ->whereDate('booking_date', $targetBooking->booking_date->toDateString())
            ->whereNotIn('status', [Booking::CANCELLED, Booking::REJECTED])
            ->whereNotIn('dispatch_status', ['cancelled'])
            ->get();

        return $sameDayBookings->first(function (Booking $existing) use ($targetMinutes, $bufferMinutes): bool {
            $existingMinutes = $this->timeToMinutes((string) $existing->booking_time);

            return abs($existingMinutes - $targetMinutes) < $bufferMinutes;
        });
    }

    public function resolveVehicleForDriver(Driver $driver, ?int $explicitVehicleId = null): ?Vehicle
    {
        if ($explicitVehicleId !== null) {
            return Vehicle::query()->with('vehicleType')->find($explicitVehicleId);
        }

        $driver->loadMissing('activeAssignment.vehicle.vehicleType');

        return $driver->activeAssignment?->vehicle;
    }

    /**
     * Evaluate dispatch eligibility, vehicle capacity, and timing conflicts without mutating state.
     *
     * @return array{eligible: bool, capacity_ok: bool, conflict: array<string, mixed>|null, warnings: array<int, string>}
     */
    public function evaluateConflicts(Booking $booking, Driver $driver, ?int $explicitVehicleId = null): array
    {
        $warnings = [];
        $driver->loadMissing('documents');
        $eligible = $driver->isDispatchEligible();

        if (! $eligible) {
            $warnings[] = "Driver {$driver->name} has expired compliance documents or is inactive.";
        }

        $vehicle = $this->resolveVehicleForDriver($driver, $explicitVehicleId);
        $capacityOk = true;
        if ($vehicle) {
            if ($vehicle->status !== 'active') {
                $capacityOk = false;
                $warnings[] = "Vehicle {$vehicle->name} is currently {$vehicle->status}.";
            } elseif ($vehicle->vehicleType && $vehicle->vehicleType->passenger_capacity < $booking->passengers) {
                $capacityOk = false;
                $warnings[] = "Vehicle {$vehicle->name} seats {$vehicle->vehicleType->passenger_capacity}, but booking requires {$booking->passengers} passengers.";
            }
        }

        $conflict = $this->findDriverConflict($driver, $booking);
        if ($conflict) {
            $warnings[] = "Schedule overlap with {$conflict->booking_code} at ".substr((string) $conflict->booking_time, 0, 5).'.';
        }

        return [
            'eligible' => $eligible,
            'capacity_ok' => $capacityOk,
            'conflict' => $conflict ? [
                'id' => $conflict->id,
                'booking_code' => $conflict->booking_code,
                'booking_time' => substr((string) $conflict->booking_time, 0, 5),
            ] : null,
            'warnings' => $warnings,
        ];
    }

    public function dispatchBooking(
        Booking $booking,
        ?int $driverId,
        string $dispatchStatus,
        ?string $notes = null,
        ?int $explicitVehicleId = null,
        bool $overrideConflict = false,
        ?User $actor = null
    ): Booking {
        $driver = $driverId ? Driver::query()->with(['documents', 'activeAssignment.vehicle.vehicleType'])->findOrFail($driverId) : null;
        $vehicle = null;

        if ($driver) {
            $check = $this->evaluateConflicts($booking, $driver, $explicitVehicleId);

            if (! $check['eligible']) {
                throw ValidationException::withMessages([
                    'driver_id' => $check['warnings'][0] ?? 'Selected driver is not dispatch-eligible.',
                ]);
            }

            if (! $check['capacity_ok']) {
                throw ValidationException::withMessages([
                    'vehicle_id' => implode(' ', $check['warnings']),
                ]);
            }

            if ($check['conflict'] !== null && ! $overrideConflict) {
                throw ValidationException::withMessages([
                    'driver_id' => "Driver {$driver->name} already has booking {$check['conflict']['booking_code']} at {$check['conflict']['booking_time']}.",
                ]);
            }

            $vehicle = $this->resolveVehicleForDriver($driver, $explicitVehicleId);
        }

        $previousDriverId = $booking->driver_id;

        $updated = DB::transaction(function () use ($booking, $driver, $vehicle, $dispatchStatus, $notes, $actor): Booking {
            $nextBookingStatus = $booking->status;
            if (in_array($dispatchStatus, ['dispatched', 'en_route'], true) && in_array($booking->status, [Booking::PENDING, Booking::CONTACTED], true)) {
                $nextBookingStatus = Booking::CONFIRMED;
            } elseif ($dispatchStatus === 'completed') {
                $nextBookingStatus = Booking::COMPLETED;
            } elseif ($dispatchStatus === 'cancelled') {
                $nextBookingStatus = Booking::CANCELLED;
            }

            $effectiveDispatchStatus = $driver === null && in_array($dispatchStatus, ['dispatched', 'en_route'], true)
                ? 'unassigned'
                : $dispatchStatus;

            $booking->update([
                'driver_id' => $driver?->id,
                'vehicle_id' => $vehicle?->id,
                'dispatch_status' => $effectiveDispatchStatus,
                'dispatched_at' => $driver && ! $booking->dispatched_at ? now() : $booking->dispatched_at,
                'dispatch_notes' => $notes !== null ? $notes : $booking->dispatch_notes,
                'status' => $nextBookingStatus,
            ]);

            $auditNote = $driver
                ? "Dispatch status set to {$effectiveDispatchStatus} (Driver: {$driver->name}".($vehicle ? ", Vehicle: {$vehicle->name}" : '').').'
                : "Dispatch status set to {$effectiveDispatchStatus} (unassigned).";

            $booking->statusHistories()->create([
                'status' => $nextBookingStatus,
                'changed_by' => $actor?->id,
                'notes' => trim($auditNote.($notes ? " Note: {$notes}" : '')),
                'created_at' => now(),
            ]);

            return $booking->fresh(['customer', 'vehicleType', 'driver', 'vehicle']);
        });

        if ($driver && (int) $previousDriverId !== (int) $driver->id && in_array($updated->dispatch_status, ['dispatched', 'en_route'], true)) {
            ($this->reminderService ?? app(BookingReminderService::class))->sendDriverAssignedAlert($updated);
        }

        return $updated;
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeDispatchBooking(Booking $booking): array
    {
        $booking->loadMissing(['customer', 'vehicleType', 'driver', 'vehicle']);

        $dispatchStatus = $booking->dispatch_status ?: match ($booking->status) {
            Booking::COMPLETED => 'completed',
            Booking::CANCELLED, Booking::REJECTED => 'cancelled',
            Booking::CONFIRMED => $booking->driver_id ? 'dispatched' : 'unassigned',
            default => 'unassigned',
        };

        $vehicleLabel = $booking->vehicle
            ? "{$booking->vehicle->name} ({$booking->vehicle->registration_number})"
            : null;

        return [
            'id' => $booking->id,
            'booking_code' => $booking->booking_code,
            'customer_name' => $booking->customer?->name ?? 'Guest Customer',
            'customer_phone' => $booking->customer?->phone ?? '+358 40 000 0000',
            'booking_date' => $booking->booking_date?->format('Y-m-d') ?? today()->format('Y-m-d'),
            'booking_time' => substr((string) $booking->booking_time, 0, 5),
            'duration_min' => (int) ($booking->estimated_duration_minutes ?: max(15, (int) ceil(((float) ($booking->distance_km ?: 12)) / 35 * 60))),
            'pickup_address' => $booking->pickup_address,
            'destination_address' => $booking->destination_address,
            'passengers' => (int) $booking->passengers,
            'luggage_count' => (int) $booking->luggage_count,
            'vehicle_type' => $booking->vehicleType?->name ?? 'Standard Taxi',
            'total_fare' => (float) $booking->total_fare,
            'dispatch_status' => $dispatchStatus,
            'driver_id' => $booking->driver_id,
            'driver_name' => $booking->driver?->name,
            'vehicle_id' => $booking->vehicle_id,
            'vehicle_name' => $vehicleLabel,
            'risk_score' => (int) ($booking->estimated_risk_score ?? 20),
            'priority' => ((int) ($booking->estimated_risk_score ?? 20) >= 45 || (int) $booking->passengers >= 5) ? 'high' : 'normal',
            'notes' => $booking->dispatch_notes ?: $booking->customer_notes ?: 'Standard pickup.',
            'show_url' => route('admin.bookings.show', $booking),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeDispatchDriver(Driver $driver): array
    {
        $driver->loadMissing(['documents', 'activeAssignment.vehicle.vehicleType']);
        $vehicle = $driver->activeAssignment?->vehicle;

        return [
            'id' => $driver->id,
            'code' => $driver->code,
            'name' => $driver->name,
            'status' => $driver->status,
            'compliance' => $driver->compliance_status,
            'vehicle_id' => $vehicle?->id,
            'vehicle_name' => $vehicle ? "{$vehicle->name} ({$vehicle->registration_number})" : 'Unassigned',
            'vehicle_type' => $vehicle?->vehicleType?->name ?? 'Standard Taxi',
            'passenger_capacity' => (int) ($vehicle?->vehicleType?->passenger_capacity ?? 4),
            'shift_window' => $driver->activeAssignment?->shift_window ?? ($driver->isDispatchEligible() ? 'Flexible shift' : 'Paused (compliance hold)'),
        ];
    }

    private function timeToMinutes(string $time): int
    {
        try {
            $parsed = Carbon::parse($time);

            return $parsed->hour * 60 + $parsed->minute;
        } catch (\Throwable) {
            $parts = explode(':', $time);

            return ((int) ($parts[0] ?? 0)) * 60 + ((int) ($parts[1] ?? 0));
        }
    }
}
