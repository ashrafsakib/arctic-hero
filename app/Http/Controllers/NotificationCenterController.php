<?php

namespace App\Http\Controllers;

use App\Models\NotificationPreference;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class NotificationCenterController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = $this->loadNotifications($user);
        $prefs = $user ? NotificationPreference::forUser($user) : null;

        return view('notifications.index', [
            'notifications' => $notifications->values(),
            'preferences' => [
                'email_confirmations' => (bool) ($prefs?->email_confirmations ?? true),
                'reminder_24h' => (bool) ($prefs?->reminder_24h ?? true),
                'reminder_1h' => (bool) ($prefs?->reminder_1h ?? true),
                'driver_assigned_alert' => (bool) ($prefs?->driver_assigned_alert ?? true),
                'winter_route_advisories' => (bool) ($prefs?->winter_route_advisories ?? true),
                'preferred_channel' => (string) ($prefs?->preferred_channel ?? 'email_and_in_app'),
            ],
        ]);
    }

    private function loadNotifications($user): Collection
    {
        if ($user && method_exists($user, 'notifications')) {
            try {
                $dbItems = $user->notifications()->latest()->limit(25)->get();
                if ($dbItems->isNotEmpty()) {
                    return $dbItems->map(fn ($item): array => [
                        'id' => (string) $item->id,
                        'title' => (string) ($item->data['title'] ?? 'Booking update'),
                        'body' => (string) ($item->data['message'] ?? $item->data['body'] ?? 'Your Arctic Hero booking has been updated.'),
                        'category' => (string) ($item->data['category'] ?? 'dispatch'),
                        'booking_code' => $item->data['booking_code'] ?? null,
                        'created_at' => $item->created_at?->diffForHumans() ?? 'Recently',
                        'read' => $item->read_at !== null,
                        'action_url' => $item->data['action_url'] ?? route('dashboard'),
                        'action_label' => $item->data['action_label'] ?? 'View booking',
                    ]);
                }
            } catch (\Throwable) {
                // Fall back to sample notifications if notifications table is unavailable.
            }
        }

        return collect([
            [
                'id' => 'ntf-101',
                'title' => 'Driver assigned for your airport transfer',
                'body' => 'Mikko Virtanen (Arctic Sedan 01 · ABC-123) is assigned for your Oulu Market Square → Oulu Airport ride.',
                'category' => 'dispatch',
                'booking_code' => 'AH-2026-1042',
                'created_at' => '12 minutes ago',
                'read' => false,
                'action_url' => route('dashboard'),
                'action_label' => 'View trip details',
            ],
            [
                'id' => 'ntf-102',
                'title' => 'Winter safe-routing advisory for Oulu Airport corridor',
                'body' => 'Light snowfall & coastal wind expected (-7°C). Recommended safe route via Limingantie shows Low risk (18/100).',
                'category' => 'safety',
                'booking_code' => 'AH-2026-1042',
                'created_at' => '45 minutes ago',
                'read' => false,
                'action_url' => route('safe-routing.index'),
                'action_label' => 'Inspect safe route',
            ],
            [
                'id' => 'ntf-103',
                'title' => 'Upcoming pickup reminder — tomorrow at 09:30',
                'body' => 'Your driver will arrive 5 minutes before pickup at Kauppatori. Please allow extra winter boarding time for luggage.',
                'category' => 'reminder',
                'booking_code' => 'AH-2026-1042',
                'created_at' => '3 hours ago',
                'read' => true,
                'action_url' => route('dashboard'),
                'action_label' => 'Review booking',
            ],
            [
                'id' => 'ntf-104',
                'title' => 'Multi-stop sightseeing planner now available',
                'body' => 'Plan custom Oulu winter loops with Nallikari Lighthouse, Pikisaari, and Tietomaa before booking.',
                'category' => 'reminder',
                'booking_code' => null,
                'created_at' => '1 day ago',
                'read' => true,
                'action_url' => route('journey-planner.index'),
                'action_label' => 'Open journey planner',
            ],
        ]);
    }
}
