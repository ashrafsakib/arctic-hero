@props([
    'eyebrow' => null,
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
])

<div {{ $attributes->merge(['class' => 'ah-page-header']) }}>
    <div class="min-w-0">
        @if (! empty($breadcrumbs))
            <nav class="ah-breadcrumb" aria-label="Breadcrumb">
                @foreach ($breadcrumbs as $crumb)
                    @if (! $loop->first)
                        <span aria-hidden="true">/</span>
                    @endif
                    @if (! empty($crumb['url']))
                        <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                    @else
                        <span aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                @endforeach
            </nav>
        @endif

        @if ($eyebrow)
            <p class="ah-eyebrow">{{ $eyebrow }}</p>
        @endif

        <h1 class="ah-page-title">{{ $title }}</h1>

        @if ($subtitle)
            <p class="ah-page-subtitle">{{ $subtitle }}</p>
        @endif
    </div>

    @if (isset($actions))
        <div class="ah-header-actions">
            {{ $actions }}
        </div>
    @endif
</div>
