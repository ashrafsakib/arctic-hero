@props([
    'label',
    'value',
    'tone' => 'default',
    'meta' => null,
    'delta' => null,
    'deltaTone' => 'neutral',
    'href' => null,
    'linkLabel' => null,
])

@php
    $toneClass = match ($tone) {
        'success' => 'tone-success',
        'warning' => 'tone-warning',
        'danger' => 'tone-danger',
        'info' => 'tone-info',
        default => '',
    };
@endphp

<article {{ $attributes->merge(['class' => 'ah-kpi-card']) }}>
    <p class="ah-kpi-label">{{ $label }}</p>

    <div class="ah-kpi-value-row">
        <strong class="ah-kpi-value {{ $toneClass }}">{{ $value }}</strong>
        @if ($delta)
            <x-ui.status-badge :tone="$deltaTone" :dot="false">{{ $delta }}</x-ui.status-badge>
        @endif
    </div>

    @if ($meta)
        <p class="ah-kpi-meta">{{ $meta }}</p>
    @endif

    @if ($href && $linkLabel)
        <a class="ah-kpi-link" href="{{ $href }}">{{ $linkLabel }}</a>
    @endif
</article>
