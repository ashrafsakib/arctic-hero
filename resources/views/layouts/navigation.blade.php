<nav class="customer-nav" x-data="{ open: false }" @keydown.escape.window="open = false">
    <div class="customer-nav-inner">
        <a href="{{ route('dashboard') }}" class="customer-brand" aria-label="{{ config('company.name') }} dashboard"><span class="customer-brand-mark">A</span><span>ARCTIC <b>HERO</b></span></a>
        <div class="customer-nav-links">
            @if (Auth::user()->isAdmin())
                <a class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}" href="{{ route('admin.dashboard') }}">Admin dashboard</a>
                <a class="{{ request()->routeIs('admin.vehicles.*') ? 'is-active' : '' }}" href="{{ route('admin.vehicles.index') }}">Fleet</a>
                <a class="{{ request()->routeIs('admin.pricing-rules.*') ? 'is-active' : '' }}" href="{{ route('admin.pricing-rules.index') }}">Pricing</a>
                <a class="{{ request()->routeIs('admin.locations.*') ? 'is-active' : '' }}" href="{{ route('admin.locations.index') }}">Locations</a>
                <a class="{{ request()->routeIs('admin.reviews.*') ? 'is-active' : '' }}" href="{{ route('admin.reviews.index') }}">Reviews</a>
                <a class="{{ request()->routeIs('admin.reports.*') ? 'is-active' : '' }}" href="{{ route('admin.reports.index') }}">Reports</a>
                <a class="{{ request()->routeIs('admin.settings.*') ? 'is-active' : '' }}" href="{{ route('admin.settings.edit') }}">Settings</a>
                <a class="{{ request()->routeIs('admin.customers.*') ? 'is-active' : '' }}" href="{{ route('admin.customers.index') }}">Customers</a>
                <a class="{{ request()->routeIs('admin.drivers.*') ? 'is-active' : '' }}" href="{{ route('admin.drivers.index') }}">Drivers</a>
                <a class="{{ request()->routeIs('admin.dispatch.*') ? 'is-active' : '' }}" href="{{ route('admin.dispatch.index') }}">Dispatch</a>
                <a class="{{ request()->routeIs('admin.analytics.*') ? 'is-active' : '' }}" href="{{ route('admin.analytics.index') }}">Analytics</a>
            @elseif (Auth::user()->isDriver())
                <a class="{{ request()->routeIs('driver.dashboard') ? 'is-active' : '' }}" href="{{ route('driver.dashboard') }}">Driver portal</a>
                <a href="{{ route('safe-routing.index') }}">Oulu safe routing</a>
                <a href="{{ route('routes.index') }}">Oulu routes</a>
            @else
                <a class="{{ request()->routeIs('dashboard') ? 'is-active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a><a href="{{ route('booking.create') }}">Book a ride</a><a href="{{ url('/#services') }}">Services</a><a href="{{ route('fleet.index') }}">Our fleet</a><a href="{{ route('routes.index') }}">Oulu routes</a><a class="{{ request()->routeIs('safe-routing.*') ? 'is-active' : '' }}" href="{{ route('safe-routing.index') }}">Safe routing</a><a class="{{ request()->routeIs('journey-planner.*') ? 'is-active' : '' }}" href="{{ route('journey-planner.index') }}">Journey planner</a>
            @endif
        </div>
        <div class="customer-nav-actions">
            @if (! Auth::user()->isAdmin() && ! Auth::user()->isDriver())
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
            @endif
            <a class="customer-profile" href="{{ route('profile.edit') }}"><span>{{ substr(Auth::user()->name, 0, 1) }}</span>{{ Auth::user()->name }}</a>
            <form method="POST" action="{{ route('logout', absolute: false) }}">@csrf<button type="submit">Log out</button></form>
        </div>
        <button type="button" class="customer-menu-toggle" @click="open = !open" :aria-expanded="open.toString()" aria-controls="customer-mobile-nav" aria-label="Toggle account navigation"><span></span><span></span></button>
    </div>
    <div id="customer-mobile-nav" x-cloak x-show="open" class="customer-mobile-nav">
        @if (Auth::user()->isAdmin())
            <a href="{{ route('admin.dashboard') }}" @click="open = false">Admin dashboard</a><a href="{{ route('admin.vehicles.index') }}" @click="open = false">Fleet management</a><a href="{{ route('admin.pricing-rules.index') }}" @click="open = false">Pricing rules</a><a href="{{ route('admin.locations.index') }}" @click="open = false">Locations</a><a href="{{ route('admin.reviews.index') }}" @click="open = false">Reviews</a><a href="{{ route('admin.reports.index') }}" @click="open = false">Reports</a><a href="{{ route('admin.settings.edit') }}" @click="open = false">Company settings</a><a href="{{ route('admin.customers.index') }}" @click="open = false">Customers</a><a href="{{ route('admin.drivers.index') }}" @click="open = false">Drivers</a><a href="{{ route('admin.dispatch.index') }}" @click="open = false">Dispatch calendar</a>
        @elseif (Auth::user()->isDriver())
            <a href="{{ route('driver.dashboard') }}" @click="open = false">Driver portal</a><a href="{{ route('safe-routing.index') }}" @click="open = false">Safe routing</a><a href="{{ route('profile.edit') }}" @click="open = false">Manage profile</a>
        @else
            <a href="{{ route('dashboard') }}" @click="open = false">Dashboard</a><a href="{{ route('notifications.index') }}" @click="open = false">Notifications</a><a href="{{ route('booking.create') }}" @click="open = false">Book a ride</a><a href="{{ url('/#services') }}" @click="open = false">Services</a><a href="{{ route('fleet.index') }}" @click="open = false">Our fleet</a><a href="{{ route('routes.index') }}" @click="open = false">Oulu routes</a><a href="{{ route('safe-routing.index') }}" @click="open = false">Safe routing</a><a href="{{ route('journey-planner.index') }}" @click="open = false">Journey planner</a><a href="{{ route('profile.edit') }}" @click="open = false">Manage profile</a>
        @endif
        <form method="POST" action="{{ route('logout', absolute: false) }}">@csrf<button type="submit">Log out</button></form>
    </div>
</nav>
