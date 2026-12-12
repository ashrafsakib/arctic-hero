<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CustomerRideAlert extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(private readonly array $payload)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        if ($notifiable instanceof User) {
            $prefs = NotificationPreference::forUser($notifiable);
            if ($prefs->preferred_channel === 'in_app_only') {
                return ['database'];
            }
        }

        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = (string) ($this->payload['title'] ?? 'Arctic Hero ride update');
        $body = (string) ($this->payload['body'] ?? 'Your Arctic Hero booking has an update.');
        $actionUrl = (string) ($this->payload['action_url'] ?? url('/dashboard'));
        $actionLabel = (string) ($this->payload['action_label'] ?? 'View booking');

        return (new MailMessage())
            ->subject("Arctic Hero · {$title}")
            ->line($body)
            ->action($actionLabel, $actionUrl)
            ->line('Thank you for riding with Arctic Hero in Oulu.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => (string) ($this->payload['title'] ?? 'Ride update'),
            'body' => (string) ($this->payload['body'] ?? ''),
            'category' => (string) ($this->payload['category'] ?? 'dispatch'),
            'booking_id' => $this->payload['booking_id'] ?? null,
            'booking_code' => $this->payload['booking_code'] ?? null,
            'reminder_window' => $this->payload['reminder_window'] ?? null,
            'action_url' => (string) ($this->payload['action_url'] ?? route('dashboard')),
            'action_label' => (string) ($this->payload['action_label'] ?? 'View details'),
        ];
    }
}
