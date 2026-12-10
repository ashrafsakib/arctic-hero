@props([
    'mark' => 'A',
    'title',
    'message' => null,
])

<div {{ $attributes->merge(['class' => 'ah-empty-state']) }}>
    <span class="ah-empty-mark" aria-hidden="true">{{ $mark }}</span>
    <h3 class="text-lg font-semibold text-slate-900">{{ $title }}</h3>
    @if ($message)
        <p class="mx-auto mt-2 max-w-md text-sm text-slate-600">{{ $message }}</p>
    @endif
    @if (isset($actions))
        <div class="mt-5 flex flex-wrap justify-center gap-3">
            {{ $actions }}
        </div>
    @endif
</div>
