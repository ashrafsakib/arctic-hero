<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverDocument extends Model
{
    use HasFactory;

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_PENDING = 'pending';

    public const STATUS_EXPIRING_SOON = 'expiring_soon';

    public const STATUS_EXPIRED = 'expired';

    public const STATUSES = [
        self::STATUS_VERIFIED,
        self::STATUS_PENDING,
        self::STATUS_EXPIRING_SOON,
        self::STATUS_EXPIRED,
    ];

    protected $fillable = [
        'driver_id',
        'document_type',
        'document_number',
        'file_path',
        'file_name',
        'issued_at',
        'expires_at',
        'status',
        'verified_by',
        'verified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getEffectiveStatusAttribute(): string
    {
        if ($this->expires_at && $this->expires_at->lt(today())) {
            return self::STATUS_EXPIRED;
        }

        $warningDays = (int) config('phase2.dispatch.document_expiry_warning_days', 45);
        if ($this->expires_at && $this->expires_at->lte(today()->copy()->addDays($warningDays))) {
            return self::STATUS_EXPIRING_SOON;
        }

        return $this->status;
    }
}
