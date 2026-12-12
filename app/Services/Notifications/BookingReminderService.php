<?php

namespace App\Services\Notifications;

use App\Models\Booking;
use App\Models\NotificationPreference;
use App\Notifications\CustomerRideAlert;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
            ->with('customer.notificationPreference')
            ->whereIn('status', [Booking::PENDING, Booking::CONFIRMED])
            ->whereDate('booking_date', '>=', $now->toDateString())
            ->whereDate('booking_date', '<=', $horizon->toDateString())
            ->get();

        $customerIds = $candidates->pluck('customer_id')->filter()->unique()->values();
        $existingKeys = DB::table('notifications')
            ->where('type', CustomerRideAlert::class)
            ->whereIn('notifiable_id', $customerIds)
            ->pluck('data')
            ->map(function (string $json): string {
                $decoded = json_decode($json, true) ?: [];

                return ($decoded['booking_id'] ?? '0').':'.($decoded['reminder_window'] ?? '');
            })
            ->flip();

        foreach ($candidates as $booking) {
            $customer = $booking->customer;
            if (! $customer) {
                continue;
            }

            $pickupAt = Carbon::parse($booking->booking_date->toDateString().' '.substr((string) $booking->booking_time, 0, 5));
            if ($pickupAt->lt($now) || $pickupAt->gt($horizon)) {
                continue;
            }

            $prefs = $customer->notificationPreference ?? NotificationPreference::forUser($customer);
            $optedIn = $leadHours <= 2 ? $prefs->reminder_1h : $prefs->reminder_24h;
            if (! $optedIn) {
                continue;
            }

            $dedupeKey = "{$booking->id}:{$windowKey}";
            if ($existingKeys->has($dedupeKey)) {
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

            $existingKeys->put($dedupeKey, true);
            $sent++;
        }

        return $sent;
    }
}
