<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Booking calendar &amp; dispatch</h2>
            <a class="ah-btn ah-btn-secondary" href="{{ route('admin.bookings.index') }}">Bookings list</a>
        </div>
    </x-slot>

    <div
        class="ah-page"
        x-data="ahDispatchDashboard(@js($initialDate), @js($bookings), @js($drivers))"
    >
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Live ride operations · Phase 2"
                title="Booking calendar &amp; dispatch dashboard"
                subtitle="Schedule Oulu pickups across day and week views, pair unassigned bookings with compliant drivers, and resolve timing or capacity conflicts before dispatch."
                :breadcrumbs="[
                    ['label' => 'Admin', 'url' => route('admin.dashboard')],
                    ['label' => 'Bookings', 'url' => route('admin.bookings.index')],
                    ['label' => 'Calendar & dispatch'],
                ]"
            >
                <x-slot:actions>
                    <a class="ah-btn ah-btn-secondary" href="{{ route('admin.fleet.assignments') }}">Fleet pairings</a>
                    <a class="ah-btn ah-btn-primary" href="{{ route('admin.bookings.index') }}">Classic queue →</a>
                </x-slot:actions>
            </x-ui.page-header>

            {{-- Live Dispatch KPI Strip --}}
            <div class="ah-kpi-grid ah-kpi-cols-4">
                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Rides on selected day</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value" x-text="selectedDayBookings.length">0</strong>
                        <span class="ah-badge ah-badge-neutral font-mono" x-text="selectedDateLabel"></span>
                    </div>
                    <p class="ah-kpi-meta" x-text="'Projected fare total: ' + formatCurrency(selectedDayRevenue)"></p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Awaiting dispatch</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value tone-warning" x-text="unassignedBookings.length">0</strong>
                    </div>
                    <p class="ah-kpi-meta">Unassigned bookings across active schedule</p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Dispatched / en route</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value tone-success" x-text="activeDispatchedCount">0</strong>
                    </div>
                    <p class="ah-kpi-meta">Confirmed driver &amp; vehicle assigned</p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Available drivers</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value tone-info" x-text="eligibleDrivers.length + '/' + drivers.length">0</strong>
                    </div>
                    <p class="ah-kpi-meta">Compliance-cleared &amp; ready for dispatch</p>
                </article>
            </div>

            {{-- Toolbar: View Switcher + Date Navigation + Search --}}
            <section class="ah-card p-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Dispatch view mode">
                        <button
                            type="button"
                            class="ah-btn text-xs"
                            :class="viewMode === 'day' ? 'ah-btn-dark' : 'ah-btn-secondary'"
                            :aria-pressed="(viewMode === 'day').toString()"
                            @click="viewMode = 'day'"
                        >
                            Day timeline
                        </button>
                        <button
                            type="button"
                            class="ah-btn text-xs"
                            :class="viewMode === 'week' ? 'ah-btn-dark' : 'ah-btn-secondary'"
                            :aria-pressed="(viewMode === 'week').toString()"
                            @click="viewMode = 'week'"
                        >
                            Week calendar
                        </button>
                        <button
                            type="button"
                            class="ah-btn text-xs"
                            :class="viewMode === 'board' ? 'ah-btn-dark' : 'ah-btn-secondary'"
                            :aria-pressed="(viewMode === 'board').toString()"
                            @click="viewMode = 'board'"
                        >
                            Dispatch board
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="ah-btn ah-btn-secondary px-3 text-xs" @click="shiftDate(viewMode === 'week' ? -7 : -1)" aria-label="Previous period">← Prev</button>
                        <input
                            type="date"
                            class="min-h-10 border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
                            aria-label="Select dispatch date"
                            x-model="selectedDate"
                        >
                        <button type="button" class="ah-btn ah-btn-secondary px-3 text-xs" @click="goToday()">Today</button>
                        <button type="button" class="ah-btn ah-btn-secondary px-3 text-xs" @click="shiftDate(viewMode === 'week' ? 7 : 1)" aria-label="Next period">Next →</button>
                    </div>

                    <label class="w-full sm:w-64">
                        <span class="sr-only">Filter bookings</span>
                        <input
                            type="search"
                            class="block min-h-10 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
                            x-model="searchQuery"
                            placeholder="Filter code, customer, route..."
                        >
                    </label>
                </div>
            </section>

            {{-- Main Split Dispatch Layout (Day Timeline + Right Queue/Drivers) --}}
            <div class="ah-dispatch-layout" x-show="viewMode === 'day'">
                <section class="ah-card overflow-hidden">
                    <header class="ah-card-header">
                        <div>
                            <p class="ah-eyebrow">Day schedule</p>
                            <h2 class="ah-card-title mt-0.5" x-text="selectedDateLong"></h2>
                        </div>
                        <span class="font-mono text-xs text-slate-600" x-text="selectedDayBookings.length + ' scheduled rides'"></span>
                    </header>

                    <div class="divide-y divide-slate-200">
                        <template x-for="booking in selectedDayBookings" :key="booking.id">
                            <article class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:justify-between hover:bg-slate-50">
                                <div class="flex items-start gap-4 min-w-0">
                                    <div class="w-16 shrink-0 border border-slate-200 bg-slate-900 px-2 py-2 text-center text-white">
                                        <strong class="block font-mono text-sm text-yellow-300" x-text="booking.booking_time"></strong>
                                        <span class="block text-[10px] text-slate-300" x-text="booking.duration_min + ' min'"></span>
                                    </div>

                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-bold text-slate-900" x-text="booking.booking_code"></span>
                                            <span class="ah-badge" :class="dispatchBadgeClass(booking.dispatch_status)" x-text="formatLabel(booking.dispatch_status)"></span>
                                            <span class="ah-badge" :class="riskBadgeClass(booking.risk_score)" x-text="'Risk ' + booking.risk_score + '/100'"></span>
                                            <span x-show="booking.priority === 'high'" class="ah-badge ah-badge-danger">Priority</span>
                                        </div>

                                        <p class="mt-1.5 text-sm font-semibold text-slate-900">
                                            <span x-text="booking.pickup_address"></span>
                                            <span class="mx-1 text-yellow-700">→</span>
                                            <span x-text="booking.destination_address"></span>
                                        </p>

                                        <p class="mt-1 text-xs text-slate-600">
                                            <strong class="text-slate-800" x-text="booking.customer_name"></strong>
                                            · <span x-text="booking.passengers + ' pax, ' + booking.luggage_count + ' bags'"></span>
                                            · <span x-text="booking.vehicle_type"></span>
                                            · <strong class="text-slate-900" x-text="formatCurrency(booking.total_fare)"></strong>
                                        </p>

                                        <p class="mt-1 text-xs" :class="booking.driver_name ? 'text-emerald-800 font-medium' : 'text-amber-800 font-medium'">
                                            <span x-show="booking.driver_name" x-text="'Assigned: ' + booking.driver_name + ' · ' + booking.vehicle_name"></span>
                                            <span x-show="!booking.driver_name">No driver assigned yet</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center gap-2 sm:flex-col sm:items-end">
                                    <button
                                        type="button"
                                        class="ah-btn text-xs px-3 py-1.5"
                                        :class="booking.driver_name ? 'ah-btn-secondary' : 'ah-btn-primary'"
                                        @click="openDispatchDrawer(booking.id)"
                                        x-text="booking.driver_name ? 'Manage dispatch' : 'Assign driver'"
                                    ></button>

                                    <div class="flex gap-2 text-xs font-semibold">
                                        <button
                                            type="button"
                                            class="text-emerald-800 underline underline-offset-4"
                                            x-show="booking.dispatch_status === 'dispatched'"
                                            @click="advanceStatus(booking.id, 'en_route')"
                                        >
                                            Start trip
                                        </button>
                                        <button
                                            type="button"
                                            class="text-slate-800 underline underline-offset-4"
                                            x-show="booking.dispatch_status === 'en_route'"
                                            @click="advanceStatus(booking.id, 'completed')"
                                        >
                                            Mark completed
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </template>

                        <div x-show="selectedDayBookings.length === 0" class="p-10 text-center">
                            <p class="text-sm font-semibold text-slate-900">No bookings scheduled for <span x-text="selectedDateLong"></span>.</p>
                            <p class="mt-1 text-xs text-slate-600">Switch to Week calendar or pick another date to inspect upcoming Oulu rides.</p>
                            <button type="button" class="ah-btn ah-btn-secondary mt-4 text-xs" @click="viewMode = 'week'">View full week</button>
                        </div>
                    </div>
                </section>

                {{-- Right Sidebar: Unassigned Queue + Driver Roster --}}
                <aside class="space-y-5">
                    <x-ui.card eyebrow="Action queue" title="Unassigned bookings" subtitle="Click any booking to assign a compliant driver &amp; vehicle.">
                        <div class="space-y-3" x-show="unassignedBookings.length > 0">
                            <template x-for="item in unassignedBookings" :key="'queue-' + item.id">
                                <div class="border border-amber-200 bg-amber-50/70 p-3 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <strong class="font-mono text-slate-900" x-text="item.booking_code"></strong>
                                        <span class="font-mono font-semibold text-amber-900" x-text="item.booking_date + ' · ' + item.booking_time"></span>
                                    </div>
                                    <p class="mt-1 font-medium text-slate-900" x-text="item.customer_name + ' (' + item.passengers + ' pax · ' + item.vehicle_type + ')'"></p>
                                    <p class="mt-0.5 truncate text-slate-600" x-text="item.pickup_address + ' → ' + item.destination_address"></p>
                                    <div class="mt-2.5 flex items-center justify-between">
                                        <span class="ah-badge" :class="riskBadgeClass(item.risk_score)" x-text="'Risk ' + item.risk_score"></span>
                                        <button
                                            type="button"
                                            class="font-bold text-slate-900 underline decoration-yellow-600 underline-offset-4"
                                            @click="openDispatchDrawer(item.id)"
                                        >
                                            Assign now →
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <p x-show="unassignedBookings.length === 0" class="text-sm text-emerald-800 font-medium">
                            All scheduled bookings have assigned drivers.
                        </p>
                    </x-ui.card>

                    <x-ui.card eyebrow="Live roster" title="Drivers &amp; shift capacity">
                        <ul class="divide-y divide-slate-200">
                            <template x-for="driver in drivers" :key="'roster-' + driver.id">
                                <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0 text-xs">
                                    <div>
                                        <strong class="text-slate-900" x-text="driver.name"></strong>
                                        <span class="ml-1 font-mono text-slate-500" x-text="driver.code"></span>
                                        <span class="mt-0.5 block text-slate-600" x-text="driver.vehicle_name + ' · ' + driver.passenger_capacity + ' pax'"></span>
                                        <span class="block text-slate-500" x-text="'Shift: ' + driver.shift_window"></span>
                                    </div>
                                    <div class="flex flex-col items-end gap-1">
                                        <span class="ah-badge" :class="driver.compliance === 'expired' ? 'ah-badge-danger' : 'ah-badge-success'" x-text="driver.compliance === 'expired' ? 'Blocked' : driverTripCount(driver.id) + ' trips'"></span>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </x-ui.card>
                </aside>
            </div>

            {{-- WEEK CALENDAR VIEW --}}
            <section x-show="viewMode === 'week'" x-cloak class="space-y-3">
                <div class="ah-week-grid">
                    <template x-for="day in weekDays" :key="day.iso">
                        <div class="ah-day-column" :class="day.isSelected ? 'is-today' : ''">
                            <header class="ah-day-column-head">
                                <div class="flex items-center justify-between gap-1">
                                    <button
                                        type="button"
                                        class="text-left"
                                        @click="selectedDate = day.iso; viewMode = 'day'"
                                    >
                                        <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-500" x-text="day.weekday"></span>
                                        <strong class="text-sm font-bold text-slate-900" x-text="day.shortLabel"></strong>
                                    </button>
                                    <span class="font-mono text-xs font-semibold text-slate-600" x-text="day.items.length"></span>
                                </div>
                            </header>

                            <div class="flex-1 space-y-2 p-2">
                                <template x-for="ride in day.items" :key="'wk-' + ride.id">
                                    <button
                                        type="button"
                                        class="ah-calendar-chip"
                                        :class="'state-' + ride.dispatch_status"
                                        @click="openDispatchDrawer(ride.id)"
                                    >
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="font-mono text-[11px] font-bold text-slate-900" x-text="ride.booking_time"></span>
                                            <span class="text-[10px] font-semibold text-slate-600" x-text="ride.passengers + 'p'"></span>
                                        </div>
                                        <strong class="mt-0.5 block truncate text-xs text-slate-900" x-text="ride.customer_name"></strong>
                                        <span class="block truncate text-[11px] text-slate-600" x-text="ride.destination_address"></span>
                                        <span class="mt-1 block truncate text-[10px] font-semibold" :class="ride.driver_name ? 'text-emerald-800' : 'text-amber-800'" x-text="ride.driver_name || 'Unassigned'"></span>
                                    </button>
                                </template>
                                <p x-show="day.items.length === 0" class="py-6 text-center text-xs text-slate-400">Open schedule</p>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            {{-- KANBAN DISPATCH BOARD VIEW --}}
            <section x-show="viewMode === 'board'" x-cloak class="ah-kanban-grid">
                <template x-for="col in boardColumns" :key="col.key">
                    <div class="ah-kanban-col">
                        <div class="mb-3 flex items-center justify-between border-b border-slate-200 pb-2">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800" x-text="col.label"></h3>
                            <span class="ah-tab-count" x-text="col.items.length"></span>
                        </div>
                        <div class="space-y-2.5">
                            <template x-for="ride in col.items" :key="'kb-' + ride.id">
                                <article class="border border-slate-200 bg-white p-3 text-xs shadow-sm">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono font-bold text-slate-900" x-text="ride.booking_code"></span>
                                        <span class="font-mono text-slate-600" x-text="ride.booking_date.slice(5) + ' ' + ride.booking_time"></span>
                                    </div>
                                    <p class="mt-1 font-semibold text-slate-900" x-text="ride.customer_name"></p>
                                    <p class="mt-0.5 text-slate-600" x-text="ride.pickup_address + ' → ' + ride.destination_address"></p>
                                    <div class="mt-2.5 flex items-center justify-between border-t border-slate-100 pt-2">
                                        <span class="truncate text-[11px] font-medium text-slate-700" x-text="ride.driver_name || 'Needs driver'"></span>
                                        <button
                                            type="button"
                                            class="font-bold text-slate-900 underline decoration-yellow-500 underline-offset-4"
                                            @click="openDispatchDrawer(ride.id)"
                                        >
                                            Dispatch
                                        </button>
                                    </div>
                                </article>
                            </template>
                            <p x-show="col.items.length === 0" class="py-6 text-center text-xs text-slate-400">No bookings</p>
                        </div>
                    </div>
                </template>
            </section>
        </div>

        {{-- CONFLICT-AWARE DISPATCH ASSIGNMENT DRAWER --}}
        <x-ui.drawer name="dispatch-assign" eyebrow="Ride dispatch" title="Assign driver &amp; vehicle" size="md">
            <template x-if="activeBooking">
                <form class="space-y-5" @submit.prevent="confirmDispatch()">
                    <div class="border border-slate-200 bg-slate-50 p-4 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <strong class="font-mono text-slate-900" x-text="activeBooking.booking_code"></strong>
                            <span class="font-mono text-xs font-semibold text-slate-700" x-text="activeBooking.booking_date + ' at ' + activeBooking.booking_time"></span>
                        </div>
                        <p class="mt-2 font-semibold text-slate-900" x-text="activeBooking.pickup_address + ' → ' + activeBooking.destination_address"></p>
                        <p class="mt-1 text-xs text-slate-600">
                            <span x-text="activeBooking.customer_name + ' · ' + activeBooking.customer_phone"></span>
                            · <span x-text="activeBooking.passengers + ' pax, ' + activeBooking.luggage_count + ' bags'"></span>
                        </p>
                        <div class="mt-3 flex items-center justify-between border-t border-slate-200 pt-2.5 text-xs">
                            <span class="text-slate-600">Estimated ML route risk:</span>
                            <span class="ah-badge" :class="riskBadgeClass(activeBooking.risk_score)" x-text="activeBooking.risk_score + '/100'"></span>
                        </div>
                    </div>

                    <label class="block text-sm font-medium text-slate-700">
                        Assign driver &amp; paired vehicle
                        <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model.number="dispatchForm.driver_id">
                            <option value="">Leave unassigned</option>
                            <template x-for="d in drivers" :key="'dd-' + d.id">
                                <option :value="d.id" x-text="d.name + ' · ' + d.vehicle_name + ' (' + d.passenger_capacity + ' pax)' + (d.compliance === 'expired' ? ' [BLOCKED]' : '')"></option>
                            </template>
                        </select>
                    </label>

                    {{-- Real-Time Dispatch Validation Alerts --}}
                    <div class="ah-alert tone-danger" role="alert" x-show="dispatchDriverBlocked">
                        <strong>Compliance block:</strong> Selected driver has an expired permit and cannot be dispatched.
                    </div>

                    <div class="ah-alert tone-warning" role="alert" x-show="!dispatchDriverBlocked && dispatchCapacityWarning">
                        <strong>Capacity mismatch:</strong> This booking has <strong x-text="activeBooking.passengers"></strong> passengers, exceeding the paired vehicle's <strong x-text="selectedDriverObj?.passenger_capacity"></strong>-seat capacity. Choose a Group Van instead.
                    </div>

                    <div class="ah-alert tone-warning" role="alert" x-show="!dispatchDriverBlocked && dispatchTimeConflict">
                        <strong>Schedule overlap warning:</strong> <span x-text="selectedDriverObj?.name"></span> is already scheduled for <strong x-text="dispatchTimeConflict?.booking_code"></strong> at <strong x-text="dispatchTimeConflict?.booking_time"></strong> (within 45 min).
                    </div>

                    <label class="block text-sm font-medium text-slate-700">
                        Dispatch status
                        <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model="dispatchForm.dispatch_status">
                            <option value="unassigned">Unassigned</option>
                            <option value="dispatched">Dispatched</option>
                            <option value="en_route">En route</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </label>

                    <label class="block text-sm font-medium text-slate-700">
                        Driver dispatch notes
                        <textarea class="mt-1 block w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" rows="3" x-model="dispatchForm.notes" placeholder="Terminal gate, luggage notes, or winter route advisory"></textarea>
                    </label>

                    <div class="flex justify-end gap-3 border-t border-slate-200 pt-4">
                        <button type="button" class="ah-btn ah-btn-secondary" @click="$dispatch('close-drawer', 'dispatch-assign')">Cancel</button>
                        <button type="submit" class="ah-btn ah-btn-primary disabled:opacity-50" :disabled="dispatchDriverBlocked">
                            Save dispatch
                        </button>
                    </div>
                </form>
            </template>
        </x-ui.drawer>
    </div>
</x-app-layout>
