<nav class="customer-nav" data-portal-header="customer" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="customer-nav-inner">
        <a href="{{ route('dashboard') }}" class="customer-brand" aria-label="{{ config('company.name') }} dashboard"><span class="customer-brand-mark">A</span><span>ARCTIC <b>HERO</b></span></a>
        <div class="customer-nav-links">
            <a class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif href="{{ route('dashboard') }}">Dashboard</a>
            <a class="{{ request()->routeIs('booking.*') ? 'is-active' : '' }}" href="{{ route('booking.create') }}">Book a ride</a>
            <a class="{{ request()->routeIs('fleet.*') ? 'is-active' : '' }}" href="{{ route('fleet.index') }}">Our fleet</a>
            <a class="{{ request()->routeIs('routes.*') ? 'is-active' : '' }}" @if (request()->routeIs('routes.*')) aria-current="page" @endif href="{{ route('routes.index') }}">Oulu routes</a>
            <a class="{{ request()->routeIs('safe-routing.*') ? 'is-active' : '' }}" @if (request()->routeIs('safe-routing.*')) aria-current="page" @endif href="{{ route('safe-routing.index') }}">Safe routing</a>
            <a class="{{ request()->routeIs('journey-planner.*') ? 'is-active' : '' }}" @if (request()->routeIs('journey-planner.*')) aria-current="page" @endif href="{{ route('journey-planner.index') }}">Journey planner</a>
        </div>
        <div class="customer-nav-actions">
            <div class="ah-bell-wrap" x-data="ahNotificationBell(@js(route('notifications.index')))" @click.outside="open = false" @keydown.escape.window="open = false">
                <button
                    type="button"
                    class="ah-bell-btn"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-label="Open ride notifications"
                >
                    <span aria-hidden="true">Alerts</span>
                    <span class="ah-bell-count" x-show="unreadCount > 0" x-text="unreadCount"></span>
                </button>
                <div class="ah-bell-popover" x-cloak x-show="open" role="region" aria-label="Recent notifications">
                    <div class="flex items-center justify-between border-b border-slate-200 px-3.5 py-2.5">
                        <strong class="text-xs uppercase tracking-wider text-slate-800">Ride alerts</strong>
                        <button type="button" class="text-xs font-semibold text-slate-700 underline underline-offset-4" x-show="unreadCount > 0" @click="markAllRead()">Mark all read</button>
                    </div>
                    <ul class="max-h-72 divide-y divide-slate-100 overflow-y-auto">
                        <template x-for="item in items" :key="item.id">
                            <li class="p-3 text-xs" :class="item.read ? 'bg-white' : 'bg-[#fffef2]'">
                                <div class="flex items-start justify-between gap-2">
                                    <strong class="text-slate-900" x-text="item.title"></strong>
                                    <span class="shrink-0 font-mono text-[10px] text-slate-500" x-text="item.created_at"></span>
                                </div>
                                <p class="mt-1 text-slate-600" x-text="item.body"></p>
                            </li>
                        </template>
                    </ul>
                    <div class="border-t border-slate-200 bg-slate-50 px-3.5 py-2.5 text-right">
                        <a class="text-xs font-bold text-slate-900 underline decoration-yellow-600 underline-offset-4" :href="centerUrl">Open notification center →</a>
                    </div>
                </div>
            </div>
            <a class="customer-profile" href="{{ route('profile.edit') }}"><span>{{ substr(Auth::user()->name, 0, 1) }}</span>{{ Auth::user()->name }}</a>
            <form method="POST" action="{{ route('logout', absolute: false) }}">@csrf<button type="submit">Log out</button></form>
        </div>
        <button type="button" class="customer-menu-toggle" @click="open = !open" :aria-expanded="open.toString()" aria-controls="customer-mobile-nav" aria-label="Toggle account navigation"><span></span><span></span></button>
    </div>
    <div id="customer-mobile-nav" x-cloak x-show="open" class="customer-mobile-nav">
        <a href="{{ route('dashboard') }}" @click="open = false">Dashboard</a>
        <a href="{{ route('notifications.index') }}" @click="open = false">Notifications</a>
        <a href="{{ route('booking.create') }}" @click="open = false">Book a ride</a>
        <a href="{{ route('fleet.index') }}" @click="open = false">Our fleet</a>
        <a href="{{ route('routes.index') }}" @click="open = false">Oulu routes</a>
        <a href="{{ route('safe-routing.index') }}" @click="open = false">Safe routing</a>
        <a href="{{ route('journey-planner.index') }}" @click="open = false">Journey planner</a>
        <a href="{{ route('profile.edit') }}" @click="open = false">Manage profile</a>
        <form method="POST" action="{{ route('logout', absolute: false) }}">@csrf<button type="submit">Log out</button></form>
    </div>
</nav>
