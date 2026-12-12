<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationPreference;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $items = $user->notifications()
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn ($item): array => [
                'id' => (string) $item->id,
                'title' => (string) ($item->data['title'] ?? 'Ride update'),
                'body' => (string) ($item->data['body'] ?? $item->data['message'] ?? ''),
                'category' => (string) ($item->data['category'] ?? 'dispatch'),
                'booking_code' => $item->data['booking_code'] ?? null,
                'read' => $item->read_at !== null,
                'created_at' => $item->created_at?->diffForHumans() ?? 'Just now',
                'action_url' => (string) ($item->data['action_url'] ?? route('dashboard')),
                'action_label' => (string) ($item->data['action_label'] ?? 'View details'),
            ])
            ->values();

        return ApiResponse::ok($items, [
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markRead(Request $request, string $notificationId): JsonResponse
    {
        $data = $request->validate([
            'read' => ['required', 'boolean'],
        ]);

        $notification = $request->user()->notifications()->whereKey($notificationId)->firstOrFail();
        $data['read'] ? $notification->markAsRead() : $notification->markAsUnread();

        return ApiResponse::ok([
            'id' => (string) $notification->id,
            'read' => $notification->fresh()->read_at !== null,
        ]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $updated = $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return ApiResponse::ok(['updated' => true, 'marked_count' => $updated]);
    }

    public function destroy(Request $request, string $notificationId): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($notificationId)->firstOrFail();
        $notification->delete();

        return ApiResponse::ok(['deleted' => true, 'id' => $notificationId]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email_confirmations' => ['sometimes', 'boolean'],
            'driver_assigned_alert' => ['sometimes', 'boolean'],
            'reminder_24h' => ['sometimes', 'boolean'],
            'reminder_1h' => ['sometimes', 'boolean'],
            'winter_route_advisories' => ['sometimes', 'boolean'],
            'preferred_channel' => ['sometimes', Rule::in(config('phase2.notifications.channels', ['email_and_in_app', 'in_app_only', 'email_and_sms']))],
        ]);

        $prefs = NotificationPreference::forUser($request->user());
        $prefs->update($data);

        return ApiResponse::ok($prefs->fresh()->only([
            'email_confirmations',
            'driver_assigned_alert',
            'reminder_24h',
            'reminder_1h',
            'winter_route_advisories',
            'preferred_channel',
        ]));
    }
}
