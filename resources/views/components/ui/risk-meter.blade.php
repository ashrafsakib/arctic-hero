@props([
    'score' => 0,
    'level' => null,
    'showDisclaimer' => false,
    'label' => 'Estimated route risk',
])

@php
    $clampedScore = max(0, min(100, (int) round((float) $score)));
    $resolvedLevel = $level ? strtolower($level) : match (true) {
        $clampedScore < 25 => 'low',
        $clampedScore < 50 => 'moderate',
        $clampedScore < 75 => 'elevated',
        default => 'high',
    };

    $levelLabel = match ($resolvedLevel) {
        'low' => 'Low risk',
        'moderate' => 'Moderate risk',
        'elevated' => 'Elevated risk',
        default => 'High risk',
    };
@endphp

<div {{ $attributes->merge(['class' => 'ah-risk-meter']) }}>
    <div class="ah-risk-meter-head">
        <span class="text-slate-600 font-medium">{{ $label }}</span>
        <div class="flex items-center gap-2">
            <span class="ah-risk-score">{{ $clampedScore }}/100</span>
            <x-ui.status-badge :status="$resolvedLevel" :dot="false">{{ $levelLabel }}</x-ui.status-badge>
        </div>
    </div>

    <div
        class="ah-risk-track"
        role="progressbar"
        aria-label="{{ $label }}: {{ $clampedScore }} out of 100 ({{ $levelLabel }})"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-valuenow="{{ $clampedScore }}"
    >
        <div class="ah-risk-fill tier-{{ $resolvedLevel }}" style="width: {{ $clampedScore }}%"></div>
    </div>

    @if ($showDisclaimer)
        <p class="ah-risk-disclaimer">
            Indicative model-based estimate only; does not guarantee personal safety.
        </p>
    @endif
</div>
