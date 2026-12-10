@props([
    'caption',
    'label' => 'Data table',
    'minWidth' => '760px',
])

<section {{ $attributes->merge(['class' => 'ah-card overflow-hidden']) }}>
    @if (isset($toolbar))
        {{ $toolbar }}
    @endif

    <div class="ah-table-region" tabindex="0" role="region" aria-label="{{ $label }}">
        <table class="ah-table" style="min-width: {{ $minWidth }};">
            <caption class="sr-only">{{ $caption }}</caption>
            @if (isset($head))
                <thead>
                    {{ $head }}
                </thead>
            @endif
            <tbody>
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if (isset($footer))
        <div class="border-t border-slate-200 px-4 py-3">
            {{ $footer }}
        </div>
    @endif
</section>
