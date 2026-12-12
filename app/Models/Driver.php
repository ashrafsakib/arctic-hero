<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Driver extends Model
{
    use HasFactory;

    public const STATUS_ON_DUTY = 'on_duty';

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_OFF_DUTY = 'off_duty';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUSES = [
        self::STATUS_ON_DUTY,
        self::STATUS_AVAILABLE,
        self::STATUS_OFF_DUTY,
        self::STATUS_INACTIVE,
    ];

    protected $fillable = [
        'user_id',
        'code',
        'name',
        'email',
        'phone',
        'license_number',
        'license_expires_at',
        'status',
        'shift_zone',
        'languages',
        'emergency_contact',
        'rating',
        'on_time_rate',
        'joined_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'license_expires_at' => 'date',
            'joined_at' => 'date',
            'rating' => 'decimal:2',
            'on_time_rate' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DriverDocument::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(VehicleAssignment::class);
    }

    public function activeAssignment(): HasOne
    {
        return $this->hasOne(VehicleAssignment::class)->where('is_active', true)->latestOfMany();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Compute aggregate compliance state from license expiry and uploaded documents.
     */
    public function getComplianceStatusAttribute(): string
    {
        $warningDays = (int) config('phase2.dispatch.document_expiry_warning_days', 45);
        $today = today();

        if ($this->license_expires_at && $this->license_expires_at->lt($today)) {
            return DriverDocument::STATUS_EXPIRED;
        }

        $docs = $this->relationLoaded('documents') ? $this->documents : $this->documents()->get();

        if ($docs->contains(fn (DriverDocument $doc): bool => $doc->effective_status === DriverDocument::STATUS_EXPIRED)) {
            return DriverDocument::STATUS_EXPIRED;
        }

        if (
            ($this->license_expires_at && $this->license_expires_at->lte($today->copy()->addDays($warningDays)))
            || $docs->contains(fn (DriverDocument $doc): bool => in_array($doc->effective_status, [DriverDocument::STATUS_EXPIRING_SOON, DriverDocument::STATUS_PENDING], true))
        ) {
            return DriverDocument::STATUS_EXPIRING_SOON;
        }

        return DriverDocument::STATUS_VERIFIED;
    }

    public function isDispatchEligible(): bool
    {
        return $this->compliance_status !== DriverDocument::STATUS_EXPIRED
            && $this->status !== self::STATUS_INACTIVE;
    }
}
