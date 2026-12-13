<?php

namespace App\Models;

use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    public const PENDING = 'pending';

    public const CONTACTED = 'contacted';

    public const CONFIRMED = 'confirmed';

    public const REJECTED = 'rejected';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    public const CANCELLATION_REQUESTED = 'cancellation_requested';

    protected $fillable = ['booking_code', 'tracking_token', 'customer_id', 'pickup_address', 'pickup_lat', 'pickup_lng', 'destination_address', 'destination_lat', 'destination_lng', 'booking_date', 'booking_time', 'passengers', 'luggage_count', 'vehicle_type_id', 'driver_id', 'vehicle_id', 'distance_km', 'selected_route_id', 'estimated_risk_score', 'multi_stop_itinerary', 'estimated_duration_minutes', 'base_fare', 'distance_fare', 'time_fare', 'extra_charge', 'total_fare', 'status', 'dispatch_status', 'dispatched_at', 'customer_notes', 'admin_notes', 'dispatch_notes', 'payment_method', 'payment_status'];

    protected static function booted(): void
    {
        static::creating(function (Booking $booking): void {
            if (empty($booking->tracking_token)) {
                $booking->tracking_token = Str::random(24);
            }
        });
    }

    public function ensureTrackingToken(): string
    {
        if (! $this->tracking_token) {
            $this->forceFill(['tracking_token' => Str::random(24)])->saveQuietly();
        }

        return (string) $this->tracking_token;
    }

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'dispatched_at' => 'datetime',
            'multi_stop_itinerary' => 'array',
            'estimated_risk_score' => 'integer',
            'base_fare' => 'decimal:2',
            'distance_fare' => 'decimal:2',
            'time_fare' => 'decimal:2',
            'extra_charge' => 'decimal:2',
            'total_fare' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function riskPredictions(): HasMany
    {
        return $this->hasMany(RouteRiskPrediction::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(BookingStatusHistory::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function canCustomerRequestCancellation(): bool
    {
        return in_array($this->status, [self::PENDING, self::CONTACTED, self::CONFIRMED], true);
    }

    public function canCustomerSubmitReview(): bool
    {
        return $this->status === self::COMPLETED;
    }
}
