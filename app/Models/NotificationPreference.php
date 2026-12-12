<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'email_confirmations',
        'driver_assigned_alert',
        'reminder_24h',
        'reminder_1h',
        'winter_route_advisories',
        'preferred_channel',
    ];

    protected function casts(): array
    {
        return [
            'email_confirmations' => 'boolean',
            'driver_assigned_alert' => 'boolean',
            'reminder_24h' => 'boolean',
            'reminder_1h' => 'boolean',
            'winter_route_advisories' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function forUser(User $user): self
    {
        return self::firstOrCreate(
            ['user_id' => $user->id],
            [
                'email_confirmations' => true,
                'driver_assigned_alert' => true,
                'reminder_24h' => true,
                'reminder_1h' => true,
                'winter_route_advisories' => true,
                'preferred_channel' => 'email_and_in_app',
            ]
        );
    }
}
