@props([
    'tabs' => [],
    'initial' => null,
    'label' => 'Section tabs',
])

@php
    $firstTab = $initial ?? ($tabs[0]['id'] ?? '');
@endphp

<div x-data="ahTabs(@js($firstTab))" {{ $attributes->merge(['class' => 'ah-card overflow-hidden']) }}>
    <div class="ah-tablist" role="tablist" aria-label="{{ $label }}">
        @foreach ($tabs as $tab)
            <button
                type="button"
                role="tab"
                class="ah-tab"
                id="tab-{{ $tab['id'] }}"
                :aria-selected="(activeTab === '{{ $tab['id'] }}').toString()"
                aria-controls="panel-{{ $tab['id'] }}"
                @click="select('{{ $tab['id'] }}')"
            >
                <span>{{ $tab['label'] }}</span>
                @if (isset($tab['count']))
                    <span class="ah-tab-count">{{ $tab['count'] }}</span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="ah-card-body">
        {{ $slot }}
    </div>
</div>
