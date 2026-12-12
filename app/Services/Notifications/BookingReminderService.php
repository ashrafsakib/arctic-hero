<?php

namespace App\Services\Notifications;

use App\Models\Booking;
use App\Models\NotificationPreference;
use App\Notifications\CustomerRideAlert;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Throwable;

class BookingReminderService
{
    public function sendDriverAssignedAlert(Booking $booking): bool
    {
        $booking->loadMissing(['customer', 'driver', 'vehicle']);
        $customer = $booking->customer;
        $driver = $booking->driver;

        if (! $customer || ! $driver) {
            return false;
        }

        $prefs = NotificationPreference::forUser($customer);
        if (! $prefs->driver_assigned_alert) {
            return false;
        }

        $vehicleSummary = $booking->vehicle
            ? " ({$booking->vehicle->name} · {$booking->vehicle->registration_number})"
            : '';

        try {
            $customer->notify(new CustomerRideAlert([
                'title' => "Driver assigned for {$booking->booking_code}",
                'body' => "{$driver->name}{$vehicleSummary} is assigned for your {$booking->booking_date?->format('M j')} pickup at ".substr((string) $booking->booking_time, 0, 5).".",
                'category' => 'dispatch',
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'action_url' => route('bookings.show', $booking),
                'action_label' => 'View trip details',
            ]));

            return true;
        } catch (Throwable $exception) {
            Log::warning('Failed to send driver assigned alert.', [
                'booking_id' => $booking->id,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Dispatch upcoming trip reminders (e.g. 24h or 1h ahead) without duplicating alerts.
     */
    public function dispatchUpcomingReminders(int $leadHours = 24): int
    {
        $now = Carbon::now();
        $horizon = $now->copy()->addHours(max(1, $leadHours));
        $windowKey = "{$leadHours}h";
        $sent = 0;

        $candidates = Booking::query()
            ->with('customer')
            ->whereIn('status', [Booking::PENDING, Booking::CONFIRMED])
            ->whereDate('booking_date', '>=', $now->toDateString())
            ->whereDate('booking_date', '<=', $horizon->toDateString())
            ->get();

        foreach ($candidates as $booking) {
            $customer = $booking->customer;
            if (! $customer) {
                continue;
            }

            $pickupAt = Carbon::parse($booking->booking_date->toDateString().' '.substr((string) $booking->booking_time, 0, 5));
            if ($pickupAt->lt($now) || $pickupAt->gt($horizon)) {
                continue;
            }

            $prefs = NotificationPreference::forUser($customer);
            $optedIn = $leadHours <= 2 ? $prefs->reminder_1h : $prefs->reminder_24h;
            if (! $optedIn) {
                continue;
            }

            $alreadySent = $customer->notifications()
                ->where('type', CustomerRideAlert::class)
                ->get()
                ->contains(fn ($n): bool => (int) ($n->data['booking_id'] ?? 0) === (int) $booking->id
                    && (string) ($n->data['reminder_window'] ?? '') === $windowKey);

            if ($alreadySent) {
                continue;
            }

            $customer->notify(new CustomerRideAlert([
                'title' => "Upcoming pickup reminder ({$windowKey}) — {$booking->booking_code}",
                'body' => "Your Oulu ride from {$booking->pickup_address} to {$booking->destination_address} is scheduled for {$pickupAt->format('M j, H:i')}.",
                'category' => 'reminder',
                'booking_id' => $booking->id,
                'booking_code' => $booking->booking_code,
                'reminder_window' => $windowKey,
                'action_url' => route('bookings.show', $booking),
                'action_label' => 'Review booking',
            ]));

            $sent++;
        }

        return $sent;
    }
}
