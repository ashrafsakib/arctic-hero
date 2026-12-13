@php
    $portalUser = Auth::user();
    $portalDriver = $portalUser?->driver;
    $shiftLabel = $portalDriver
        ? \Illuminate\Support\Str::headline($portalDriver->status)
        : 'Unlinked';
@endphp

<header class="driver-header" data-portal-header="driver" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="driver-header-inner">
        <a href="{{ route('driver.dashboard') }}" class="driver-brand" aria-label="{{ config('company.name') }} Driver Portal home">
            <span class="driver-brand-mark">A</span>
            <span>
                ARCTIC <b>HERO</b>
                <small>DRIVER PORTAL</small>
            </span>
        </a>

        <nav class="driver-nav-links" aria-label="Driver portal navigation">
            <a
                class="{{ request()->routeIs('driver.*') ? 'is-active' : '' }}"
                @if (request()->routeIs('driver.*')) aria-current="page" @endif
                href="{{ route('driver.dashboard') }}"
            >My Trips &amp; Shift</a>
            <a
                class="{{ request()->routeIs('safe-routing.*') ? 'is-active' : '' }}"
                @if (request()->routeIs('safe-routing.*')) aria-current="page" @endif
                href="{{ route('safe-routing.index') }}"
            >Safe-Routing Map</a>
            <a
                class="{{ request()->routeIs('routes.*') ? 'is-active' : '' }}"
                @if (request()->routeIs('routes.*')) aria-current="page" @endif
                href="{{ route('routes.index') }}"
            >Oulu Stops &amp; Routes</a>
            <a
                class="{{ request()->routeIs('profile.*') ? 'is-active' : '' }}"
                @if (request()->routeIs('profile.*')) aria-current="page" @endif
                href="{{ route('profile.edit') }}"
            >Profile</a>
        </nav>

        <div class="driver-header-actions">
            @if ($portalDriver)
                <a href="{{ route('driver.dashboard') }}" class="driver-shift-pill" title="Current driver status">
                    <span class="driver-shift-dot" data-status="{{ $portalDriver->status }}" aria-hidden="true"></span>
                    <span>{{ $portalDriver->code }} · {{ $shiftLabel }}</span>
                </a>
            @endif
            <a class="driver-profile-chip" href="{{ route('profile.edit') }}">
                <span>{{ substr($portalUser->name, 0, 1) }}</span>
                <b>{{ $portalUser->name }}</b>
            </a>
            <form method="POST" action="{{ route('logout', absolute: false) }}">
                @csrf
                <button type="submit">Log out</button>
            </form>
        </div>

        <button
            type="button"
            class="driver-menu-toggle"
            @click="open = !open"
            :aria-expanded="open.toString()"
            aria-controls="driver-mobile-nav"
            aria-label="Toggle driver portal navigation"
        >
            <span></span>
            <span></span>
        </button>
    </div>

    <nav id="driver-mobile-nav" x-cloak x-show="open" class="driver-mobile-nav" aria-label="Driver mobile navigation">
        @if ($portalDriver)
            <div class="driver-mobile-meta">
                <strong>{{ $portalDriver->name }} ({{ $portalDriver->code }})</strong>
                <span>Status: {{ $shiftLabel }}</span>
            </div>
        @endif
        <a href="{{ route('driver.dashboard') }}" @click="open = false">My Trips &amp; Shift</a>
        <a href="{{ route('safe-routing.index') }}" @click="open = false">Safe-Routing Map</a>
        <a href="{{ route('routes.index') }}" @click="open = false">Oulu Stops &amp; Routes</a>
        <a href="{{ route('profile.edit') }}" @click="open = false">Profile</a>
        <form method="POST" action="{{ route('logout', absolute: false) }}">
            @csrf
            <button type="submit">Log out</button>
        </form>
    </nav>
</header>
