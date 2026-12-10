@props([
    'title' => null,
    'subtitle' => null,
    'eyebrow' => null,
    'flush' => false,
])

<section {{ $attributes->merge(['class' => 'ah-card']) }}>
    @if ($title || $eyebrow || isset($actions))
        <header class="ah-card-header">
            <div class="min-w-0">
                @if ($eyebrow)
                    <p class="ah-eyebrow mb-1">{{ $eyebrow }}</p>
                @endif
                @if ($title)
                    <h2 class="ah-card-title">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="ah-card-subtitle">{{ $subtitle }}</p>
                @endif
            </div>
            @if (isset($actions))
                <div class="flex flex-wrap items-center gap-2">
                    {{ $actions }}
                </div>
            @endif
        </header>
    @endif

    <div class="{{ $flush ? 'ah-card-body-flush' : 'ah-card-body' }}">
        {{ $slot }}
    </div>
</section>
