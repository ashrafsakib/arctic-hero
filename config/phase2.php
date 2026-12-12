<?php

return [
    'routing' => [
        'driver' => env('PHASE2_ROUTING_DRIVER', env('ROUTING_PROVIDER_URL') ? 'osrm' : 'heuristic'),
        'base_url' => rtrim((string) env('PHASE2_ROUTING_URL', env('ROUTING_PROVIDER_URL', '')), '/'),
        'api_key' => env('PHASE2_ROUTING_API_KEY'),
        'timeout_seconds' => (int) env('PHASE2_ROUTING_TIMEOUT', 6),
        'retries' => (int) env('PHASE2_ROUTING_RETRIES', 1),
        'default_winter_speed_kmh' => (float) env('PHASE2_WINTER_SPEED_KMH', 36.0),
        'max_alternatives' => 3,
        'oulu_bounds' => [
            'min_lat' => 64.75,
            'max_lat' => 65.25,
            'min_lng' => 25.05,
            'max_lng' => 25.95,
        ],
    ],

    'ml_risk' => [
        'driver' => env('PHASE2_ML_RISK_DRIVER', env('PHASE2_ML_RISK_URL') ? 'http' : 'heuristic'),
        'base_url' => rtrim((string) env('PHASE2_ML_RISK_URL', ''), '/'),
        'token' => env('PHASE2_ML_RISK_TOKEN'),
        'timeout_seconds' => (int) env('PHASE2_ML_RISK_TIMEOUT', 5),
        'retries' => (int) env('PHASE2_ML_RISK_RETRIES', 1),
        'cache_ttl_seconds' => (int) env('PHASE2_ML_RISK_CACHE_TTL', 300),
        'model_version' => env('PHASE2_ML_MODEL_VERSION', 'arctic-risk-v1.0-local'),
        'disclaimer' => 'The safe-routing feature reports an estimated risk derived from available model outputs and data. These estimates are indicative only, and the feature does not guarantee the personal safety of any passenger.',
    ],

    'dispatch' => [
        'conflict_buffer_minutes' => (int) env('PHASE2_DISPATCH_CONFLICT_BUFFER', 45),
        'document_expiry_warning_days' => (int) env('PHASE2_DOC_EXPIRY_WARNING_DAYS', 45),
        'shift_windows' => [
            'Morning (06:00–14:00)',
            'Day (10:00–18:00)',
            'Evening (14:00–22:00)',
            'Night (22:00–06:00)',
        ],
    ],

    'notifications' => [
        'reminder_lead_hours' => [24, 1],
        'channels' => ['email_and_in_app', 'in_app_only', 'email_and_sms'],
    ],
];
