@props([
    'status' => null,
    'tone' => null,
    'dot' => true,
])

@php
    $normalized = strtolower(str_replace([' ', '-'], '_', (string) $status));

    $resolvedTone = $tone ?? match ($normalized) {
        'active', 'available', 'verified', 'valid', 'confirmed', 'completed', 'on_duty', 'operational', 'read', 'delivered' => 'success',
        'pending', 'maintenance', 'expiring', 'expiring_soon', 'scheduled', 'en_route', 'assigned', 'in_progress', 'cancellation_requested', 'unread' => 'warning',
        'expired', 'inactive', 'suspended', 'rejected', 'cancelled', 'out_of_service', 'overdue', 'failed', 'blocked' => 'danger',
        'dispatched', 'info', 'draft', 'in_review' => 'info',
        'low', 'risk_low' => 'risk-low',
        'moderate', 'medium', 'risk_moderate' => 'risk-moderate',
        'elevated', 'risk_elevated' => 'risk-elevated',
        'high', 'critical', 'risk_high' => 'risk-high',
        default => 'neutral',
    };

    $badgeClass = 'ah-badge ah-badge-' . $resolvedTone;
    $label = trim((string) $slot) !== ''
        ? $slot
        : \Illuminate\Support\Str::headline($status ?? 'Unknown');
@endphp

<span {{ $attributes->merge(['class' => $badgeClass]) }}>
    @if ($dot)
        <span class="ah-badge-dot" aria-hidden="true"></span>
    @endif
    <span>{{ $label }}</span>
</span>
