@props([
    'mapId' => 'ah-phase2-map',
    'title' => 'Interactive route map',
    'subtitle' => 'Oulu, Finland',
    'ariaLabel' => 'Interactive map of Oulu routes and risk zones',
    'showRiskLegend' => true,
    'showDisclaimer' => true,
    'height' => '28rem',
])

<section {{ $attributes->merge(['class' => 'ah-map-shell']) }}>
    <header class="ah-map-toolbar">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-widest text-yellow-300">{{ $subtitle }}</p>
            <h2 class="mt-0.5 text-base font-semibold text-white">{{ $title }}</h2>
        </div>

        @if (isset($controls))
            <div class="flex flex-wrap items-center gap-2">
                {{ $controls }}
            </div>
        @endif
    </header>

    <div class="ah-map-viewport" style="min-height: {{ $height }};">
        <div
            id="{{ $mapId }}"
            class="h-full w-full"
            style="min-height: {{ $height }};"
            role="application"
            aria-label="{{ $ariaLabel }}"
        ></div>
        @if (isset($overlay))
            {{ $overlay }}
        @endif
    </div>

    <footer class="ah-map-footer">
        @if ($showRiskLegend)
            <div class="ah-map-legend" aria-label="Route risk level legend">
                <span class="ah-legend-item"><span class="ah-legend-swatch" style="background: var(--ah-risk-low-bar);"></span>Low risk (0–24)</span>
                <span class="ah-legend-item"><span class="ah-legend-swatch" style="background: var(--ah-risk-moderate-bar);"></span>Moderate (25–49)</span>
                <span class="ah-legend-item"><span class="ah-legend-swatch" style="background: var(--ah-risk-elevated-bar);"></span>Elevated (50–74)</span>
                <span class="ah-legend-item"><span class="ah-legend-swatch" style="background: var(--ah-risk-high-bar);"></span>High risk (75–100)</span>
            </div>
        @endif

        @if ($showDisclaimer)
            <p class="m-0 text-xs text-slate-600">
                Estimated risk is model-derived and indicative only; it does not guarantee personal safety.
            </p>
        @endif
    </footer>
</section>
