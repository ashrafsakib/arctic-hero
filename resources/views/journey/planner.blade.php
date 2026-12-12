<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tourist Journey Planner | {{ config('company.name', 'Arctic Hero') }}</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f1f1ef] text-[#171714] antialiased">
    <a class="admin-skip-link" href="#main-content">Skip to main content</a>

    <header class="site-header" x-data="{ open: false }">
        <div class="utility-bar">
            <div class="utility-inner">
                <div class="utility-contact">
                    <a href="tel:{{ config('company.phone') }}">{{ config('company.phone') }}</a>
                    <a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a>
                </div>
                <div class="utility-social">
                    <span>OULU, FINLAND</span>
                    <span>MULTI-STOP TOURIST ITINERARIES</span>
                </div>
            </div>
        </div>
        <div class="header-inner">
            <a href="{{ url('/') }}" class="brand" aria-label="Arctic Hero home"><span class="brand-mark"></span><span>ARCTIC <b>HERO</b></span></a>
            <nav class="desktop-nav" aria-label="Main navigation">
                <a href="{{ url('/') }}#services">Services</a>
                <a href="{{ route('fleet.index') }}">Our fleet</a>
                <a href="{{ route('booking.create') }}">Book a ride</a>
                <a href="{{ route('routes.index') }}">Oulu routes</a>
                <a href="{{ route('safe-routing.index') }}">Safe routing</a>
                <a href="{{ route('journey-planner.index') }}" aria-current="page">Journey planner</a>
                <a href="{{ route('contact.index') }}">Contact</a>
            </nav>
            <div class="header-actions">
                @auth
                    <a href="{{ route('dashboard') }}" class="text-link">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="text-link">Log in</a>
                @endauth
                <a href="{{ route('booking.create') }}" class="button button-small">Book a taxi <span class="arrow">↗</span></a>
            </div>
            <button type="button" class="menu-toggle" @click="open = !open" :aria-expanded="open.toString()" aria-label="Toggle navigation"><span></span><span></span></button>
            <nav x-cloak x-show="open" class="mobile-nav" aria-label="Mobile navigation">
                <a href="{{ url('/') }}#services" @click="open = false">Services</a>
                <a href="{{ route('fleet.index') }}" @click="open = false">Our fleet</a>
                <a href="{{ route('booking.create') }}" @click="open = false">Book a ride</a>
                <a href="{{ route('routes.index') }}" @click="open = false">Oulu routes</a>
                <a href="{{ route('safe-routing.index') }}" @click="open = false">Safe routing</a>
                <a href="{{ route('journey-planner.index') }}" aria-current="page" @click="open = false">Journey planner</a>
                <a href="{{ route('contact.index') }}" @click="open = false">Contact</a>
            </nav>
        </div>
    </header>

    <main
        id="main-content"
        tabindex="-1"
        x-data="ahJourneyPlanner(@js($attractions), @js($vehicleTypes), @js($presetTours), @js(route('booking.create')))"
    >
        {{-- Hero Banner --}}
        <section class="ah-safe-hero">
            <div class="ah-safe-hero-inner">
                <div>
                    <p class="ah-eyebrow text-yellow-300">Phase 2 · Oulu Sightseeing &amp; Transfers</p>
                    <h1>Tourist Journey Planner</h1>
                    <p class="mt-2 max-w-2xl text-sm text-white/80">
                        Build custom multi-stop Oulu sightseeing loops or airport-to-attraction itineraries with live stopover timing, winter route risk indicators, and transparent fare estimates.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('safe-routing.index') }}" class="ah-btn ah-btn-secondary text-xs">Safe-routing map</a>
                    <a href="{{ route('booking.create') }}" class="ah-btn ah-btn-primary text-xs">Direct booking ↗</a>
                </div>
            </div>
        </section>

        <div class="ah-page">
            <div class="ah-container ah-stack">
                {{-- Curated One-Click Preset Tours --}}
                <section aria-label="Curated Oulu tourist itineraries">
                    <div class="mb-3 flex items-center justify-between">
                        <p class="ah-eyebrow">Quick-start Oulu itineraries</p>
                        <span class="text-xs text-slate-500">Click any tour to pre-populate your multi-stop route</span>
                    </div>
                    <div class="grid gap-3 md:grid-cols-3">
                        <template x-for="tour in presetTours" :key="tour.id">
                            <button
                                type="button"
                                class="border p-4 text-left transition"
                                :class="activePresetId === tour.id ? 'border-slate-900 bg-[#fffef2] shadow-sm' : 'border-slate-200 bg-white hover:border-slate-900'"
                                @click="applyPresetTour(tour)"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <strong class="text-sm font-bold text-slate-900" x-text="tour.name"></strong>
                                    <span class="ah-badge ah-badge-neutral font-mono" x-text="tour.stop_ids.length + ' stops'"></span>
                                </div>
                                <p class="mt-1.5 text-xs leading-relaxed text-slate-600" x-text="tour.summary"></p>
                            </button>
                        </template>
                    </div>
                </section>

                {{-- Main Split Multi-Stop Workspace --}}
                <div class="ah-journey-grid">
                    {{-- LEFT COLUMN: Trip Settings + Ordered Stops + Attraction Library --}}
                    <div class="space-y-5">
                        {{-- Journey Settings --}}
                        <x-ui.card eyebrow="Trip configuration" title="Group, timing &amp; vehicle">
                            <div class="grid gap-3.5 sm:grid-cols-3">
                                <label class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Start time
                                    <input type="time" class="mt-1 block min-h-10 w-full border-slate-300 text-sm font-normal text-slate-900 focus:border-yellow-600 focus:ring-yellow-500" x-model="startTime">
                                </label>
                                <label class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Passengers
                                    <input type="number" min="1" max="8" class="mt-1 block min-h-10 w-full border-slate-300 text-sm font-normal text-slate-900 focus:border-yellow-600 focus:ring-yellow-500" x-model.number="passengers" @change="ensureVehicleCapacity()">
                                </label>
                                <label class="text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Vehicle class
                                    <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm font-normal text-slate-900 focus:border-yellow-600 focus:ring-yellow-500" x-model.number="vehicleTypeId">
                                        <template x-for="vt in vehicleTypes" :key="'vt-' + vt.id">
                                            <option :value="vt.id" :disabled="vt.passenger_capacity < passengers" x-text="vt.name + ' (' + vt.passenger_capacity + 'p)'"></option>
                                        </template>
                                    </select>
                                </label>
                            </div>

                            <label class="mt-3.5 flex items-center gap-2.5 border border-slate-200 bg-slate-50 p-3 text-xs font-medium text-slate-800 cursor-pointer">
                                <input type="checkbox" class="border-slate-400 text-slate-900 focus:ring-yellow-500" x-model="roundTrip" @change="renderJourneyMap()">
                                <span><strong>Round-trip loop:</strong> Return to starting pickup stop after the last sightseeing stop</span>
                            </label>
                        </x-ui.card>

                        {{-- Ordered Multi-Stop Itinerary Builder --}}
                        <x-ui.card eyebrow="Your route" title="Ordered stops &amp; stopovers">
                            <x-slot:actions>
                                <button
                                    type="button"
                                    class="ah-btn ah-btn-secondary px-2.5 py-1 text-xs"
                                    x-show="stops.length >= 3"
                                    @click="optimizeOrder()"
                                >
                                    Optimize order
                                </button>
                                <button
                                    type="button"
                                    class="text-xs font-semibold text-red-800 underline underline-offset-4"
                                    x-show="stops.length > 0"
                                    @click="clearStops()"
                                >
                                    Clear
                                </button>
                            </x-slot:actions>

                            <div class="space-y-2.5" x-show="scheduledStops.length > 0">
                                <template x-for="(stop, index) in scheduledStops" :key="stop.uid">
                                    <div class="ah-stop-item">
                                        <span class="ah-stop-number" x-text="String(index + 1).padStart(2, '0')"></span>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <strong class="block text-sm text-slate-900" x-text="stop.name"></strong>
                                                    <span class="block truncate text-xs text-slate-500" x-text="stop.address"></span>
                                                </div>
                                                <span class="font-mono text-xs font-semibold text-slate-800" x-text="stop.timeWindowLabel"></span>
                                            </div>

                                            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2 text-xs">
                                                <div class="flex items-center gap-2">
                                                    <template x-if="index > 0 && (index < scheduledStops.length - 1 || roundTrip)">
                                                        <label class="inline-flex items-center gap-1.5 text-slate-600">
                                                            <span>Stopover:</span>
                                                            <select
                                                                class="border-slate-300 py-0.5 pl-2 pr-6 text-xs focus:border-yellow-600 focus:ring-yellow-500"
                                                                :value="stop.stay_minutes"
                                                                @change="updateStay(index, Number($event.target.value))"
                                                            >
                                                                <option value="0">Drop-off only</option>
                                                                <option value="15">15 min</option>
                                                                <option value="30">30 min</option>
                                                                <option value="45">45 min</option>
                                                                <option value="60">60 min</option>
                                                                <option value="90">90 min</option>
                                                            </select>
                                                        </label>
                                                    </template>
                                                    <span x-show="index === 0" class="ah-badge ah-badge-success">Pickup start</span>
                                                    <span x-show="index > 0 && index === scheduledStops.length - 1 && !roundTrip" class="ah-badge ah-badge-info">Final destination</span>
                                                </div>

                                                <div class="flex items-center gap-2 font-semibold">
                                                    <button
                                                        type="button"
                                                        class="border border-slate-300 px-1.5 py-0.5 text-slate-700 hover:border-slate-900 disabled:opacity-30"
                                                        :disabled="index === 0"
                                                        @click="moveStop(index, -1)"
                                                        aria-label="Move stop up"
                                                    >↑</button>
                                                    <button
                                                        type="button"
                                                        class="border border-slate-300 px-1.5 py-0.5 text-slate-700 hover:border-slate-900 disabled:opacity-30"
                                                        :disabled="index === stops.length - 1"
                                                        @click="moveStop(index, 1)"
                                                        aria-label="Move stop down"
                                                    >↓</button>
                                                    <button
                                                        type="button"
                                                        class="text-red-700 hover:text-red-950 px-1"
                                                        @click="removeStop(index)"
                                                        aria-label="Remove stop"
                                                    >&times;</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <div x-show="roundTrip && stops.length >= 2" class="border border-dashed border-slate-400 bg-slate-50 px-4 py-2.5 text-xs text-slate-700">
                                    <strong>Return leg:</strong> Ends back at <strong x-text="stops[0]?.name"></strong> at <strong class="font-mono" x-text="finalArrivalTime"></strong>.
                                </div>
                            </div>

                            <div x-show="stops.length === 0" class="py-6 text-center text-sm text-slate-600">
                                Add at least 2 Oulu stops from the attraction library below or click a preset tour above.
                            </div>
                        </x-ui.card>

                        {{-- Curated Oulu Attraction Library --}}
                        <x-ui.card eyebrow="Oulu sightseeing library" title="Add stops to your journey">
                            <div class="mb-3 flex flex-wrap gap-1.5" role="group" aria-label="Filter attractions by category">
                                <template x-for="cat in categories" :key="'cat-' + cat">
                                    <button
                                        type="button"
                                        class="border px-2.5 py-1 text-xs font-semibold"
                                        :class="selectedCategory === cat ? 'border-slate-900 bg-slate-900 text-yellow-300' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-900'"
                                        @click="selectedCategory = cat"
                                        x-text="cat"
                                    ></button>
                                </template>
                            </div>

                            <div class="ah-poi-grid">
                                <template x-for="poi in filteredAttractions" :key="poi.id">
                                    <article class="flex flex-col justify-between border border-slate-200 bg-slate-50/70 p-3.5">
                                        <div>
                                            <div class="flex items-start justify-between gap-2">
                                                <strong class="text-sm text-slate-900" x-text="poi.name"></strong>
                                                <span class="ah-badge ah-badge-neutral text-[10px]" x-text="poi.category"></span>
                                            </div>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-600" x-text="poi.highlight"></p>
                                        </div>
                                        <div class="mt-3 flex items-center justify-between border-t border-slate-200 pt-2.5 text-xs">
                                            <span class="text-slate-500" x-text="poi.default_stay ? 'Suggested stay: ' + poi.default_stay + ' min' : 'Transfer hub'"></span>
                                            <button
                                                type="button"
                                                class="font-bold text-slate-900 underline decoration-yellow-600 underline-offset-4 hover:text-yellow-800"
                                                @click="addStop(poi)"
                                                x-text="hasStop(poi.id) ? '+ Add again' : '+ Add stop'"
                                            ></button>
                                        </div>
                                    </article>
                                </template>
                            </div>
                        </x-ui.card>
                    </div>

                    {{-- RIGHT COLUMN: Multi-Stop Map + Fare Summary + Leg Timetable --}}
                    <div class="space-y-5">
                        <x-ui.map-shell
                            mapId="journey-planner-map"
                            title="Multi-Stop Oulu Route Map"
                            subtitle="Numbered itinerary &amp; leg risk preview"
                            ariaLabel="Interactive multi-stop tourist journey map of Oulu"
                            height="28rem"
                        >
                            <x-slot:controls>
                                <button
                                    type="button"
                                    class="border px-2.5 py-1 text-xs font-semibold transition"
                                    :class="pinMode ? 'border-yellow-300 bg-yellow-300 text-slate-950' : 'border-white/30 text-white hover:border-yellow-300'"
                                    @click="pinMode = !pinMode"
                                    x-text="pinMode ? 'Click map to place stop (active)' : '+ Pin custom stop'"
                                ></button>
                                <button
                                    type="button"
                                    class="border border-white/30 px-2.5 py-1 text-xs font-semibold text-yellow-300 hover:border-yellow-300"
                                    @click="fitJourneyBounds()"
                                >
                                    Fit journey
                                </button>
                            </x-slot:controls>
                        </x-ui.map-shell>

                        {{-- Live Journey Metrics & Transparent Multi-Stop Fare Breakdown --}}
                        <x-ui.card eyebrow="Journey summary &amp; fare estimate" title="Estimated multi-stop charter" aria-live="polite">
                            <div class="grid gap-3 sm:grid-cols-4">
                                <div class="border border-slate-200 bg-slate-50 p-3">
                                    <span class="block text-xs text-slate-500">Total distance</span>
                                    <strong class="mt-1 block font-mono text-lg text-slate-900" x-text="formatDistance(totalDistanceKm)"></strong>
                                </div>
                                <div class="border border-slate-200 bg-slate-50 p-3">
                                    <span class="block text-xs text-slate-500">Total duration</span>
                                    <strong class="mt-1 block font-mono text-lg text-slate-900" x-text="formatDuration(totalJourneyMinutes)"></strong>
                                    <span class="text-[11px] text-slate-500" x-text="totalDriveMinutes + 'm drive · ' + totalStayMinutes + 'm stops'"></span>
                                </div>
                                <div class="border border-slate-200 bg-slate-50 p-3">
                                    <span class="block text-xs text-slate-500">Avg route risk</span>
                                    <div class="mt-1 flex items-center gap-1.5">
                                        <strong class="font-mono text-lg text-slate-900" x-text="averageRiskScore + '/100'"></strong>
                                    </div>
                                    <span class="ah-badge mt-1" :class="getRiskTier(averageRiskScore).badgeClass" x-text="getRiskTier(averageRiskScore).label"></span>
                                </div>
                                <div class="border border-slate-900 bg-slate-900 p-3 text-white">
                                    <span class="block text-xs text-yellow-300">Estimated total</span>
                                    <strong class="mt-1 block font-mono text-xl text-white" x-text="formatCurrency(fareBreakdown.total)"></strong>
                                    <span class="text-[11px] text-slate-300" x-text="selectedVehicle?.name"></span>
                                </div>
                            </div>

                            <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-200 pt-4 text-xs sm:grid-cols-4">
                                <div>
                                    <dt class="text-slate-500">Base fare</dt>
                                    <dd class="mt-0.5 font-mono font-semibold text-slate-900" x-text="formatCurrency(fareBreakdown.base)"></dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Distance fare</dt>
                                    <dd class="mt-0.5 font-mono font-semibold text-slate-900" x-text="formatCurrency(fareBreakdown.distance)"></dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Driving time</dt>
                                    <dd class="mt-0.5 font-mono font-semibold text-slate-900" x-text="formatCurrency(fareBreakdown.driving)"></dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Stopover waiting</dt>
                                    <dd class="mt-0.5 font-mono font-semibold text-slate-900" x-text="formatCurrency(fareBreakdown.waiting)"></dd>
                                </div>
                            </dl>

                            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                                <button type="button" class="ah-btn ah-btn-secondary text-xs" @click="copyItinerary()" :disabled="legs.length === 0">
                                    Copy itinerary summary
                                </button>
                                <a
                                    class="ah-btn ah-btn-primary text-xs"
                                    :href="bookingHandoffUrl"
                                    :class="legs.length === 0 ? 'pointer-events-none opacity-50' : ''"
                                >
                                    Book this multi-stop journey ↗
                                </a>
                            </div>
                        </x-ui.card>

                        {{-- Leg-by-Leg Schedule & Risk Breakdown --}}
                        <x-ui.data-table
                            caption="Leg-by-leg driving timetable and indicative winter risk for your tourist itinerary"
                            label="Multi-stop leg timetable"
                            minWidth="620px"
                        >
                            <x-slot:head>
                                <tr>
                                    <th scope="col">Leg</th>
                                    <th scope="col">Route segment</th>
                                    <th scope="col">Schedule</th>
                                    <th scope="col">Distance / Drive</th>
                                    <th scope="col">Est. risk</th>
                                </tr>
                            </x-slot:head>

                            <template x-for="(leg, idx) in legs" :key="leg.id">
                                <tr>
                                    <td class="font-mono text-xs font-bold text-slate-600" x-text="'L' + (idx + 1)"></td>
                                    <td>
                                        <strong class="text-slate-900" x-text="leg.from.name"></strong>
                                        <span class="mx-1 text-yellow-700">→</span>
                                        <strong class="text-slate-900" x-text="leg.to.name"></strong>
                                    </td>
                                    <td class="whitespace-nowrap font-mono text-xs text-slate-700" x-text="leg.departTime + ' – ' + leg.arriveTime"></td>
                                    <td class="whitespace-nowrap font-mono text-xs text-slate-800" x-text="formatDistance(leg.distanceKm) + ' · ' + leg.driveMin + 'm'"></td>
                                    <td>
                                        <span class="ah-badge" :class="getRiskTier(leg.riskScore).badgeClass" x-text="leg.riskScore + '/100'"></span>
                                    </td>
                                </tr>
                            </template>
                            <tr x-show="legs.length === 0">
                                <td colspan="5" class="py-8 text-center text-sm text-slate-500">
                                    Add at least 2 stops to generate your leg-by-leg timetable.
                                </td>
                            </tr>
                        </x-ui.data-table>
                    </div>
                </div>
            </div>
        </div>

        <x-ui.toast-stack />
    </main>

    <footer class="site-footer">
        <div class="fleet-footer-row">
            <a href="{{ url('/') }}" class="brand light-brand"><span class="brand-mark"></span><span>ARCTIC <b>HERO</b></span></a>
            <span>Oulu, Finland · Tourist Journey Planner</span>
            <a href="{{ route('safe-routing.index') }}">Safe routing</a>
            <span>© {{ date('Y') }} Arctic Hero</span>
        </div>
    </footer>
</body>
</html>
