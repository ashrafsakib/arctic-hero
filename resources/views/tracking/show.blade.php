<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Live Trip Tracker · {{ $snapshot['booking_code'] }} | {{ config('company.name', 'Arctic Hero') }}</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f1f1ef] text-[#171714] antialiased">
    <a class="admin-skip-link" href="#main-content">Skip to main content</a>

    <header class="bg-[#11110f] text-white border-b border-white/10">
        <div class="ah-container flex min-h-16 flex-wrap items-center justify-between gap-4 py-3">
            <a href="{{ url('/') }}" class="customer-brand">
                <span class="customer-brand-mark">A</span>
                <span>ARCTIC <b>HERO</b></span>
            </a>
            <div class="flex flex-wrap items-center gap-4 text-xs">
                <span class="font-mono text-yellow-300">LIVE TRIP TRACKER</span>
                <a class="text-white/80 hover:text-yellow-300" href="tel:{{ config('company.phone') }}">Dispatch: {{ config('company.phone') }}</a>
            </div>
        </div>
    </header>

    <main
        id="main-content"
        tabindex="-1"
        class="ah-page"
        x-data="ahLiveTripTracker(@js($snapshot), @js($pollUrl), @js($shareUrl))"
    >
        <div class="ah-container ah-stack">
            {{-- Live Status Hero --}}
            <section class="border border-slate-900 bg-[#18313a] p-6 text-white">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="ah-eyebrow text-yellow-300">
                            Booking <span class="font-mono" x-text="trip.booking_code"></span> · <span x-text="trip.booking_date + ' at ' + trip.booking_time"></span>
                        </p>
                        <h1 class="mt-1.5 text-3xl font-semibold uppercase tracking-tight" style="font-family: var(--ah-font-display);" x-text="trip.stage_label"></h1>
                        <p class="mt-1 text-sm text-white/85" x-text="trip.eta_label" aria-live="polite"></p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" class="ah-btn ah-btn-secondary text-xs" @click="copyShareLink()">
                            Copy tracking link
                        </button>
                        <button type="button" class="ah-btn ah-btn-primary text-xs" @click="refreshNow()" :disabled="refreshing">
                            <span x-show="!refreshing">Refresh status</span>
                            <span x-show="refreshing">Updating...</span>
                        </button>
                    </div>
                </div>

                {{-- 5-Step Live Progress Stepper --}}
                <div class="mt-6" x-show="!trip.cancelled">
                    <ol class="grid gap-2 sm:grid-cols-5" aria-label="Live trip progress">
                        <template x-for="(step, idx) in steps" :key="step.key">
                            <li
                                class="border px-3 py-2.5 text-xs transition"
                                :class="trip.stage_index >= idx ? 'border-yellow-300 bg-yellow-300 text-slate-950 font-bold' : 'border-white/20 bg-white/5 text-white/65'"
                            >
                                <span class="block font-mono text-[10px]" x-text="'0' + (idx + 1)"></span>
                                <span x-text="step.label"></span>
                            </li>
                        </template>
                    </ol>
                </div>

                <div x-show="trip.cancelled" x-cloak class="mt-4 border-l-4 border-red-400 bg-red-950/60 px-4 py-3 text-sm text-red-100" role="alert">
                    This ride has been cancelled. Contact Arctic Hero dispatch if you need to schedule a new pickup.
                </div>
            </section>

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1.45fr)_minmax(290px,0.85fr)]">
                {{-- Live Route Map --}}
                <x-ui.map-shell
                    mapId="live-trip-map"
                    title="Oulu Pickup & Destination Route"
                    subtitle="Live ride route"
                    ariaLabel="Map showing pickup and destination for this tracked ride"
                    :showRiskLegend="false"
                    :showDisclaimer="false"
                    height="24rem"
                >
                    <x-slot:controls>
                        <span class="font-mono text-xs text-yellow-300" x-text="'Last sync: ' + (trip.updated_at || 'Live')"></span>
                    </x-slot:controls>
                </x-ui.map-shell>

                {{-- Journey & Driver/Vehicle Card --}}
                <aside class="space-y-5">
                    <x-ui.card eyebrow="Journey route" title="Pickup & destination">
                        <div class="space-y-4 text-sm">
                            <div class="border-l-2 border-emerald-600 pl-3">
                                <span class="block text-xs text-slate-500">Pickup location</span>
                                <strong class="text-slate-900" x-text="trip.pickup_address"></strong>
                            </div>
                            <div class="border-l-2 border-red-600 pl-3">
                                <span class="block text-xs text-slate-500">Destination</span>
                                <strong class="text-slate-900" x-text="trip.destination_address"></strong>
                            </div>
                        </div>

                        <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-200 pt-4 text-xs">
                            <div>
                                <dt class="text-slate-500">Vehicle class</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900" x-text="trip.vehicle_class"></dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">Passengers</dt>
                                <dd class="mt-0.5 font-semibold text-slate-900" x-text="trip.passengers + ' pax'"></dd>
                            </div>
                            <div x-show="trip.distance_km">
                                <dt class="text-slate-500">Est. distance</dt>
                                <dd class="mt-0.5 font-mono font-semibold text-slate-900" x-text="trip.distance_km + ' km'"></dd>
                            </div>
                            <div x-show="trip.estimated_duration_minutes">
                                <dt class="text-slate-500">Est. duration</dt>
                                <dd class="mt-0.5 font-mono font-semibold text-slate-900" x-text="trip.estimated_duration_minutes + ' min'"></dd>
                            </div>
                        </dl>
                    </x-ui.card>

                    <x-ui.card eyebrow="Assigned crew" title="Driver & vehicle">
                        <template x-if="trip.driver">
                            <dl class="space-y-3 text-sm">
                                <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                    <dt class="text-xs text-slate-500">Driver</dt>
                                    <dd class="font-semibold text-slate-900" x-text="trip.driver.first_name + ' · ' + trip.driver.rating + ' ★'"></dd>
                                </div>
                                <template x-if="trip.vehicle">
                                    <div class="space-y-2.5">
                                        <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                            <dt class="text-xs text-slate-500">Vehicle</dt>
                                            <dd class="font-semibold text-slate-900" x-text="trip.vehicle.name"></dd>
                                        </div>
                                        <div class="flex items-center justify-between">
                                            <dt class="text-xs text-slate-500">License plate</dt>
                                            <dd class="font-mono font-bold text-slate-900" x-text="trip.vehicle.registration"></dd>
                                        </div>
                                    </div>
                                </template>
                            </dl>
                        </template>
                        <template x-if="!trip.driver">
                            <p class="text-sm text-slate-600">Our Oulu dispatch desk is assigning your driver. This page refreshes automatically.</p>
                        </template>
                    </x-ui.card>

                    <p class="text-xs text-slate-500">
                        Privacy notice: This shareable link shows live ride progress only and hides passenger contact details.
                    </p>
                </aside>
            </div>
        </div>

        <x-ui.toast-stack />
    </main>
</body>
</html>
