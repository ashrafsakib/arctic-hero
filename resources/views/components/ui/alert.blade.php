@props([
    'tone' => 'info',
    'dismissible' => false,
])

@php
    $role = in_array($tone, ['danger', 'warning'], true) ? 'alert' : 'status';
@endphp

<div
    x-data="{ visible: true }"
    x-show="visible"
    role="{{ $role }}"
    {{ $attributes->merge(['class' => 'ah-alert tone-' . $tone]) }}
>
    <div class="min-w-0 flex-1">{{ $slot }}</div>

    @if ($dismissible)
        <button
            type="button"
            class="text-current opacity-75 hover:opacity-100 font-bold px-1"
            @click="visible = false"
            aria-label="Dismiss notification"
        >
            &times;
        </button>
    @endif
</div>
