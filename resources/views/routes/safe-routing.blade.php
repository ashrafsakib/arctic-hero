<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Safe-Routing Map | {{ config('company.name', 'Arctic Hero') }}</title>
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
                    <span>ML SAFE-ROUTING · WINTER ADVISORY</span>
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
                <a href="{{ route('safe-routing.index') }}" aria-current="page">Safe routing</a>
                <a href="{{ route('journey-planner.index') }}">Journey planner</a>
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
                <a href="{{ route('safe-routing.index') }}" aria-current="page" @click="open = false">Safe routing</a>
                <a href="{{ route('contact.index') }}" @click="open = false">Contact</a>
            </nav>
        </div>
    </header>

    <main
        id="main-content"
        tabindex="-1"
        x-data="ahSafeRoutingMap(@js($locations), @js($initialPayload), @js($presetCorridors), @js(route('booking.create')))"
    >
        {{-- Arctic Hero Safe-Routing Hero Banner --}}
        <section class="ah-safe-hero">
            <div class="ah-safe-hero-inner">
                <div>
                    <p class="ah-eyebrow text-yellow-300">Phase 2 · ML Risk-Aware Navigation · Oulu</p>
                    <h1>Safe-Routing Map</h1>
                    <p class="mt-2 max-w-2xl text-sm text-white/80">
                        Compare alternative Oulu taxi corridors with segment-level winter risk estimates, road hazard advisories, and direct booking handoff.
                    </p>
                </div>

                <div class="ah-weather-strip" aria-label="Current Oulu winter road context">
                    <span class="ah-weather-pill">
                        <strong class="font-mono text-yellow-300" x-text="weather.temperature_c + '°C'"></strong>
                        <span x-text="weather.condition"></span>
                    </span>
                    <span class="ah-weather-pill">
                        <span>Visibility:</span>
                        <strong class="font-mono" x-text="weather.visibility_km + ' km'"></strong>
                    </span>
                    <span class="ah-weather-pill">
                        <span x-text="dataSource === 'api' ? 'Live ML API' : 'Sample ML API'"></span>
                        <span class="font-mono text-yellow-300" x-text="evaluatedAt"></span>
                    </span>
                </div>
            </div>
        </section>

        <div class="ah-page">
            <div class="ah-container ah-stack">
                {{-- Mandatory Proposal Section 6.3 Disclaimer --}}
                <x-ui.alert tone="info">
                    <strong>Indicative risk estimate:</strong>
                    The safe-routing feature reports an estimated risk derived from available model outputs and road data. These estimates are indicative only and do not guarantee the personal safety of any passenger.
                </x-ui.alert>

                {{-- Main Safe-Routing Planner + Interactive Leaflet Map --}}
                <div class="ah-safe-routing-grid">
                    {{-- LEFT PANEL: Route Inputs + Alternative Route Cards --}}
                    <div class="space-y-4">
                        <x-ui.card eyebrow="Corridor planner" title="Select origin & destination">
                            <form class="space-y-3.5" @submit.prevent="evaluateRoutes()">
                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Pickup stop
                                    <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm font-normal text-slate-900 focus:border-yellow-600 focus:ring-yellow-500" x-model="originName">
                                        <template x-for="loc in locations" :key="'orig-' + loc.id">
                                            <option :value="loc.name" x-text="loc.name"></option>
                                        </template>
                                    </select>
                                </label>

                                <div class="flex justify-end">
                                    <button
                                        type="button"
                                        class="text-xs font-semibold text-slate-700 underline decoration-yellow-600 underline-offset-4 hover:text-slate-950"
                                        @click="swapEndpoints()"
                                    >
                                        ↕ Swap origin &amp; destination
                                    </button>
                                </div>

                                <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                    Destination stop
                                    <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm font-normal text-slate-900 focus:border-yellow-600 focus:ring-yellow-500" x-model="destinationName">
                                        <template x-for="loc in locations" :key="'dest-' + loc.id">
                                            <option :value="loc.name" x-text="loc.name"></option>
                                        </template>
                                    </select>
                                </label>

                                <div class="grid grid-cols-2 gap-3">
                                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Departure window
                                        <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm font-normal text-slate-900 focus:border-yellow-600 focus:ring-yellow-500" x-model="timeWindow">
                                            <option value="daylight">Daylight (09–15)</option>
                                            <option value="evening">Evening (16–21)</option>
                                            <option value="night">Night (22–05)</option>
                                        </select>
                                    </label>

                                    <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600">
                                        Route priority
                                        <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm font-normal text-slate-900 focus:border-yellow-600 focus:ring-yellow-500" x-model="preference">
                                            <option value="safest">Safest (lowest risk)</option>
                                            <option value="balanced">Balanced</option>
                                            <option value="fastest">Fastest ETA</option>
                                        </select>
                                    </label>
                                </div>

                                <button type="submit" class="ah-btn ah-btn-primary w-full" :disabled="loading">
                                    <span x-show="!loading">Evaluate safe routes →</span>
                                    <span x-show="loading">Calculating risk scores...</span>
                                </button>
                            </form>

                            <div class="mt-4 border-t border-slate-200 pt-3">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Quick Oulu presets</p>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    <template x-for="preset in presets" :key="preset.id">
                                        <button
                                            type="button"
                                            class="border border-slate-300 bg-slate-50 px-2.5 py-1 text-xs font-medium text-slate-800 hover:border-slate-900 hover:bg-yellow-50"
                                            @click="applyPreset(preset)"
                                            x-text="preset.label"
                                        ></button>
                                    </template>
                                </div>
                            </div>
                        </x-ui.card>

                        {{-- Alternative Route Selector Cards --}}
                        <div class="space-y-3" aria-label="Alternative safe routes">
                            <div class="flex items-center justify-between px-1" aria-live="polite">
                                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">Evaluated routes (<span x-text="routes.length"></span>)</h2>
                                <span class="font-mono text-xs text-slate-500" x-text="modelVersion"></span>
                            </div>

                            <template x-for="route in routes" :key="route.id">
                                <article
                                    class="ah-route-card"
                                    :class="[
                                        selectedRouteId === route.id ? 'is-selected' : '',
                                        'tier-' + getRiskTier(route.risk_score).key
                                    ]"
                                    @click="selectRoute(route.id)"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span x-show="route.recommended" class="ah-badge ah-badge-success">Recommended</span>
                                                <span class="ah-badge ah-badge-neutral" x-text="route.tag"></span>
                                            </div>
                                            <h3 class="mt-1.5 text-sm font-bold text-slate-900">
                                                <button
                                                    type="button"
                                                    class="text-left hover:underline"
                                                    :aria-pressed="(selectedRouteId === route.id).toString()"
                                                    @click.stop="selectRoute(route.id)"
                                                    x-text="route.name"
                                                ></button>
                                            </h3>
                                        </div>
                                        <span class="ah-badge" :class="getRiskTier(route.risk_score).badgeClass" x-text="route.risk_score + '/100 · ' + getRiskTier(route.risk_score).label"></span>
                                    </div>

                                    {{-- Risk Score Progress Bar --}}
                                    <div class="mt-2.5">
                                        <div class="ah-risk-track" role="progressbar" :aria-valuenow="route.risk_score" aria-valuemin="0" aria-valuemax="100">
                                            <div class="ah-risk-fill" :class="getRiskTier(route.risk_score).fillClass" :style="'width:' + route.risk_score + '%'"></div>
                                        </div>
                                    </div>

                                    <div class="mt-3 flex flex-wrap items-center gap-4 text-xs text-slate-700">
                                        <span><strong class="font-mono text-slate-900" x-text="formatDistance(route.distance_km)"></strong></span>
                                        <span><strong class="font-mono text-slate-900" x-text="formatDuration(route.duration_min)"></strong></span>
                                        <span>Est. <strong class="font-mono text-slate-900" x-text="formatCurrency(route.estimated_fare)"></strong></span>
                                        <span class="ml-auto text-[11px] text-slate-500" x-text="'Confidence ' + route.confidence_pct + '%'"></span>
                                    </div>

                                    <p class="mt-2 text-xs leading-relaxed text-slate-600" x-text="route.summary"></p>

                                    <div class="mt-2.5 flex flex-wrap gap-1.5">
                                        <template x-for="factor in route.factors" :key="factor">
                                            <span class="border border-slate-200 bg-slate-50 px-2 py-0.5 text-[11px] text-slate-700" x-text="factor"></span>
                                        </template>
                                    </div>

                                    <div class="mt-3 flex items-center justify-between border-t border-slate-200 pt-2.5" x-show="selectedRouteId === route.id">
                                        <button
                                            type="button"
                                            class="text-xs font-semibold text-slate-800 underline underline-offset-4 hover:text-slate-950"
                                            @click.stop="openRiskExplain(route.id)"
                                        >
                                            Explain risk score
                                        </button>
                                        <a
                                            class="ah-btn ah-btn-primary px-3 py-1.5 text-xs"
                                            :href="bookingUrlForRoute(route)"
                                            @click.stop
                                        >
                                            Book this route ↗
                                        </a>
                                    </div>
                                </article>
                            </template>
                        </div>
                    </div>

                    {{-- RIGHT PANEL: Interactive Leaflet Map + Segment Risk Breakdown --}}
                    <div class="space-y-4">
                        <x-ui.map-shell
                            mapId="safe-routing-map"
                            title="Oulu ML Safe-Routing Overlay"
                            subtitle="Interactive segment risk visualization"
                            ariaLabel="Interactive Oulu safe-routing map with color-coded road risk segments and winter hazard markers"
                            height="32rem"
                        >
                            <x-slot:controls>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-white cursor-pointer">
                                    <input type="checkbox" class="border-white/40 bg-transparent text-yellow-400 focus:ring-yellow-400" x-model="layers.alternatives" @change="renderMapLayers()">
                                    <span>Alternatives</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-white cursor-pointer">
                                    <input type="checkbox" class="border-white/40 bg-transparent text-yellow-400 focus:ring-yellow-400" x-model="layers.segmentColors" @change="renderMapLayers()">
                                    <span>Segment risk</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-white cursor-pointer">
                                    <input type="checkbox" class="border-white/40 bg-transparent text-yellow-400 focus:ring-yellow-400" x-model="layers.hazards" @change="renderMapLayers()">
                                    <span>Hazards</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs font-medium text-white cursor-pointer">
                                    <input type="checkbox" class="border-white/40 bg-transparent text-yellow-400 focus:ring-yellow-400" x-model="layers.stops" @change="renderMapLayers()">
                                    <span>Oulu stops</span>
                                </label>
                                <button
                                    type="button"
                                    class="border border-white/30 px-2.5 py-1 text-xs font-semibold text-yellow-300 hover:border-yellow-300"
                                    @click="fitActiveRoute()"
                                >
                                    Fit route
                                </button>
                            </x-slot:controls>
                        </x-ui.map-shell>

                        {{-- Segment-by-Segment Risk Inspector for Selected Route --}}
                        <x-ui.card
                            eyebrow="Selected route segments"
                            title="Road segment risk breakdown"
                            subtitle="Click any segment below to zoom and inspect that stretch on the map."
                        >
                            <template x-if="selectedRoute">
                                <div class="space-y-4">
                                    <div class="ah-segment-grid">
                                        <template x-for="(seg, idx) in selectedRoute.segments" :key="seg.id">
                                            <button
                                                type="button"
                                                class="ah-segment-card"
                                                :class="focusedSegmentId === seg.id ? 'is-focused' : ''"
                                                @click="focusSegment(seg)"
                                            >
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-mono text-[11px] font-bold text-slate-500" x-text="'SEG 0' + (idx + 1)"></span>
                                                    <span class="ah-badge" :class="getRiskTier(seg.risk_score).badgeClass" x-text="seg.risk_score + '/100'"></span>
                                                </div>
                                                <strong class="mt-1.5 block text-sm text-slate-900" x-text="seg.name"></strong>
                                                <div class="mt-2 ah-risk-track">
                                                    <div class="ah-risk-fill" :class="getRiskTier(seg.risk_score).fillClass" :style="'width:' + seg.risk_score + '%'"></div>
                                                </div>
                                                <p class="mt-2 text-xs text-slate-600" x-text="seg.note"></p>
                                                <span class="mt-1.5 block font-mono text-[11px] text-slate-500" x-text="formatDistance(seg.length_km)"></span>
                                            </button>
                                        </template>
                                    </div>

                                    {{-- Winter Hazard Zones List --}}
                                    <div class="border-t border-slate-200 pt-4">
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Active Oulu corridor advisories</h3>
                                        <div class="mt-2.5 grid gap-2.5 sm:grid-cols-3">
                                            <template x-for="hz in hazardZones" :key="hz.id">
                                                <button
                                                    type="button"
                                                    class="border border-slate-200 bg-slate-50 p-3 text-left text-xs hover:border-slate-900"
                                                    @click="focusHazard(hz)"
                                                >
                                                    <div class="flex items-center justify-between gap-2">
                                                        <strong class="text-slate-900" x-text="hz.title"></strong>
                                                        <span class="ah-badge" :class="getRiskTier(hz.risk_score).badgeClass" x-text="hz.risk_score"></span>
                                                    </div>
                                                    <p class="mt-1 text-slate-600" x-text="hz.advisory"></p>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </x-ui.card>
                    </div>
                </div>

                @include('routes.partials.route-comparison')
            </div>
        </div>

        <x-ui.toast-stack />
    </main>

    <footer class="site-footer">
        <div class="fleet-footer-row">
            <a href="{{ url('/') }}" class="brand light-brand"><span class="brand-mark"></span><span>ARCTIC <b>HERO</b></span></a>
            <span>Oulu, Finland · Safe-Routing Map</span>
            <a href="{{ route('routes.index') }}">Oulu routes</a>
            <span>© {{ date('Y') }} Arctic Hero</span>
        </div>
    </footer>
</body>
</html>
