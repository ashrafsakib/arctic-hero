@props([
    'name',
    'eyebrow' => 'Details',
    'title' => '',
    'size' => 'md',
])

<div
    x-data="ahDrawer(@js($name))"
    x-cloak
    x-show="open"
    x-on:open-drawer.window="handleOpen($event.detail)"
    x-on:close-drawer.window="handleClose($event.detail)"
    x-on:keydown.escape.window="if (open) close()"
    x-on:keydown.tab="trapFocus($event)"
    class="ah-drawer-root"
    role="dialog"
    aria-modal="true"
    :aria-labelledby="'drawer-title-' + name"
>
    <div class="ah-drawer-backdrop" @click="close()" aria-hidden="true"></div>

    <div class="ah-drawer-panel {{ $size === 'lg' ? 'size-lg' : '' }}">
        <header class="ah-drawer-header">
            <div class="min-w-0">
                <p class="ah-eyebrow">{{ $eyebrow }}</p>
                <h2 :id="'drawer-title-' + name" class="ah-drawer-title" x-text="dynamicTitle || @js($title)">{{ $title }}</h2>
            </div>
            <button type="button" class="ah-drawer-close" @click="close()" aria-label="Close panel">
                &times;
            </button>
        </header>

        <div class="ah-drawer-body">
            {{ $slot }}
        </div>

        @if (isset($footer))
            <footer class="ah-drawer-footer">
                {{ $footer }}
            </footer>
        @endif
    </div>
</div>
