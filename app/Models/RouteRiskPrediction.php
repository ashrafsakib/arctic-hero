<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteRiskPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id',
        'requested_by',
        'origin_name',
        'origin_lat',
        'origin_lng',
        'destination_name',
        'destination_lat',
        'destination_lng',
        'time_window',
        'preference',
        'source',
        'model_version',
        'recommended_route_id',
        'recommended_risk_score',
        'routes_count',
        'latency_ms',
        'weather_context',
        'routes_payload',
    ];

    protected function casts(): array
    {
        return [
            'origin_lat' => 'float',
            'origin_lng' => 'float',
            'destination_lat' => 'float',
            'destination_lng' => 'float',
            'recommended_risk_score' => 'integer',
            'routes_count' => 'integer',
            'latency_ms' => 'integer',
            'weather_context' => 'array',
            'routes_payload' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
