@props([
    'action' => '',
    'method' => 'get',
    'clearUrl' => null,
    'hasActiveFilters' => false,
    'submitLabel' => 'Filter',
])

<form
    {{ $attributes->merge(['class' => 'ah-filter-bar']) }}
    @if ($action) action="{{ $action }}" @endif
    method="{{ $method }}"
>
    {{ $slot }}

    <button class="ah-btn ah-btn-dark" type="submit">{{ $submitLabel }}</button>

    @if ($clearUrl && $hasActiveFilters)
        <a class="min-h-10 px-2 py-2 text-sm text-slate-700 underline underline-offset-4" href="{{ $clearUrl }}">
            Clear
        </a>
    @endif
</form>
