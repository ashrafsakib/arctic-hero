{{-- Phase 2 Task 6: Route Comparison & Risk Visualization Interface --}}
<section class="space-y-5" aria-labelledby="route-comparison-heading">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="ah-eyebrow">Decision support · Phase 2</p>
            <h2 id="route-comparison-heading" class="mt-1 text-2xl font-semibold text-slate-900">
                Route comparison &amp; risk visualization
            </h2>
            <p class="mt-1 text-sm text-slate-600">
                Compare estimated winter risk, travel time, fare trade-offs, and multi-factor ML risk scores side by side before booking.
            </p>
        </div>

        <div class="flex flex-wrap gap-2" role="group" aria-label="Risk visualization mode">
            <button
                type="button"
                class="ah-btn text-xs"
                :class="comparisonChartMode === 'overall' ? 'ah-btn-dark' : 'ah-btn-secondary'"
                @click="comparisonChartMode = 'overall'"
            >
                Overall risk
            </button>
            <button
                type="button"
                class="ah-btn text-xs"
                :class="comparisonChartMode === 'factors' ? 'ah-btn-dark' : 'ah-btn-secondary'"
                @click="comparisonChartMode = 'factors'"
            >
                4-factor profile
            </button>
            <button
                type="button"
                class="ah-btn text-xs"
                :class="comparisonChartMode === 'tradeoff' ? 'ah-btn-dark' : 'ah-btn-secondary'"
                @click="comparisonChartMode = 'tradeoff'"
            >
                Risk vs. ETA
            </button>
        </div>
    </div>

    {{-- Trade-Off Highlights Strip --}}
    <div class="ah-compare-strip">
        <article class="ah-compare-highlight is-accent" x-show="tradeoffSummary">
            <p class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Safest vs. fastest trade-off</p>
            <p class="mt-1.5 text-lg font-bold text-slate-900">
                <span x-text="tradeoffSummary ? '−' + tradeoffSummary.riskReductionPct + '% lower risk' : ''"></span>
                <span class="text-sm font-medium text-slate-600" x-text="tradeoffSummary ? 'for +' + tradeoffSummary.extraMin + ' min' : ''"></span>
            </p>
            <p class="mt-1 text-xs text-slate-600">
                Choosing <strong x-text="safestRoute?.tag"></strong> lowers estimated risk by
                <strong class="font-mono" x-text="tradeoffSummary?.riskSaved + ' pts'"></strong>
                <span x-show="tradeoffSummary && tradeoffSummary.fareDiff > 0" x-text="'(+' + formatCurrency(tradeoffSummary?.fareDiff) + ' est. fare)'"></span>.
            </p>
        </article>

        <article class="ah-compare-highlight" x-show="peakSegmentInfo">
            <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Highest-risk segment watch</p>
            <p class="mt-1.5 text-base font-bold text-slate-900" x-text="peakSegmentInfo?.name"></p>
            <div class="mt-1.5 flex items-center justify-between gap-2 text-xs">
                <span class="ah-badge" :class="getRiskTier(peakSegmentInfo?.risk_score || 0).badgeClass" x-text="(peakSegmentInfo?.risk_score || 0) + '/100 peak'"></span>
                <button
                    type="button"
                    class="font-semibold text-slate-900 underline decoration-yellow-600 underline-offset-4"
                    @click="if (peakSegmentInfo) { selectRoute(peakSegmentInfo.routeId); focusSegment(peakSegmentInfo); }"
                >
                    Locate on map →
                </button>
            </div>
        </article>

        <article class="ah-compare-highlight">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Time-of-day risk context</p>
            <p class="mt-1.5 text-base font-bold capitalize text-slate-900" x-text="timeWindow + ' winter conditions'"></p>
            <p class="mt-1 text-xs text-slate-600">
                <span x-text="timeWindow === 'night' ? 'Darkness & sub-zero frost add +14 baseline risk points.' : (timeWindow === 'evening' ? 'Dusk commute & snowfall add +6 baseline risk points.' : 'Daylight visibility keeps baseline winter risk lower.')"></span>
            </p>
        </article>
    </div>

    {{-- Interactive Visual Risk Comparison Chart --}}
    <x-ui.card
        eyebrow="Visual risk analysis"
        title="Alternative corridor risk comparison"
        subtitle="Switch chart modes above to compare overall score, multi-factor winter drivers, or travel-time trade-offs."
    >
        {{-- Mode 1: Overall Risk Score Bars --}}
        <div class="space-y-4" x-show="comparisonChartMode === 'overall'">
            <template x-for="route in routes" :key="'chart-overall-' + route.id">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                class="font-semibold text-slate-900 underline decoration-transparent underline-offset-4 hover:decoration-yellow-600"
                                @click="selectRoute(route.id)"
                                x-text="route.name"
                            ></button>
                            <span x-show="selectedRouteId === route.id" class="ah-badge ah-badge-neutral">Selected</span>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="font-mono font-bold text-slate-900" x-text="route.risk_score + '/100'"></span>
                            <span class="ah-badge" :class="getRiskTier(route.risk_score).badgeClass" x-text="getRiskTier(route.risk_score).label"></span>
                        </div>
                    </div>
                    <div class="ah-tradeoff-track" role="progressbar" :aria-valuenow="route.risk_score" aria-valuemin="0" aria-valuemax="100" :aria-label="route.name + ' risk score ' + route.risk_score + ' out of 100'">
                        <div class="h-full transition-all duration-300" :class="'ah-risk-fill ' + getRiskTier(route.risk_score).fillClass" :style="'width:' + route.risk_score + '%'"></div>
                    </div>
                </div>
            </template>
        </div>

        {{-- Mode 2: 4-Factor Risk Profile --}}
        <div class="grid gap-5 md:grid-cols-3" x-show="comparisonChartMode === 'factors'" x-cloak>
            <template x-for="route in routes" :key="'chart-factors-' + route.id">
                <article
                    class="border p-4"
                    :class="selectedRouteId === route.id ? 'border-slate-900 bg-[#fffef2]' : 'border-slate-200 bg-slate-50/50'"
                >
                    <div class="flex items-start justify-between gap-2 border-b border-slate-200 pb-2.5">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500" x-text="route.tag"></span>
                            <h3 class="text-sm font-bold text-slate-900" x-text="route.name"></h3>
                        </div>
                        <span class="ah-badge" :class="getRiskTier(route.risk_score).badgeClass" x-text="route.risk_score"></span>
                    </div>

                    <div class="mt-3 space-y-2.5">
                        <template x-for="dim in riskDimensions" :key="route.id + '-' + dim.key">
                            <div class="ah-factor-bar-row text-xs">
                                <span class="truncate text-slate-600" :title="dim.label" x-text="dim.label"></span>
                                <div class="ah-risk-track">
                                    <div
                                        class="ah-risk-fill"
                                        :class="getRiskTier(routeBreakdownValue(route, dim.key)).fillClass"
                                        :style="'width:' + routeBreakdownValue(route, dim.key) + '%'"
                                    ></div>
                                </div>
                                <span class="text-right font-mono font-semibold text-slate-800" x-text="routeBreakdownValue(route, dim.key)"></span>
                            </div>
                        </template>
                    </div>
                </article>
            </template>
        </div>

        {{-- Mode 3: Risk vs. Travel Time Trade-Off --}}
        <div class="space-y-5" x-show="comparisonChartMode === 'tradeoff'" x-cloak>
            <template x-for="route in routes" :key="'chart-trade-' + route.id">
                <div class="border border-slate-200 p-4" :class="selectedRouteId === route.id ? 'bg-[#fffef2] border-slate-900' : 'bg-white'">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <strong class="text-sm text-slate-900" x-text="route.name"></strong>
                        <span class="font-mono text-xs text-slate-600" x-text="formatDuration(route.duration_min) + ' · ' + formatDistance(route.distance_km) + ' · ' + formatCurrency(route.estimated_fare)"></span>
                    </div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <div class="flex justify-between text-xs text-slate-600">
                                <span>Estimated risk</span>
                                <strong class="font-mono text-slate-900" x-text="route.risk_score + '/100'"></strong>
                            </div>
                            <div class="mt-1 ah-tradeoff-track">
                                <div class="ah-risk-fill" :class="getRiskTier(route.risk_score).fillClass" :style="'width:' + route.risk_score + '%'"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-xs text-slate-600">
                                <span>Relative travel time</span>
                                <strong class="font-mono text-slate-900" x-text="formatDuration(route.duration_min) + ' (' + timeDeltaLabel(route) + ')'"></strong>
                            </div>
                            <div class="mt-1 ah-tradeoff-track">
                                <div class="h-full bg-slate-900" :style="'width:' + Math.round((route.duration_min / maxDurationMin) * 100) + '%'"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </x-ui.card>

    {{-- Side-by-Side Route Comparison Matrix --}}
    <x-ui.data-table
        caption="Side-by-side comparison of alternative routes with risk and journey metrics"
        label="Route comparison matrix"
        minWidth="860px"
    >
        <x-slot:head>
            <tr>
                <th scope="col">Corridor &amp; recommendation</th>
                <th scope="col">Risk score</th>
                <th scope="col">Travel time</th>
                <th scope="col">Distance</th>
                <th scope="col">Est. fare</th>
                <th scope="col">Road / Light / Traffic</th>
                <th scope="col" class="text-right">Actions</th>
            </tr>
        </x-slot:head>

        <template x-for="route in routes" :key="'matrix-' + route.id">
            <tr :class="selectedRouteId === route.id ? 'ah-compare-col-active' : ''">
                <td>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <strong class="text-slate-900" x-text="route.name"></strong>
                        <span x-show="route.recommended" class="ah-badge ah-badge-success">Recommended</span>
                    </div>
                    <span class="mt-0.5 block text-xs text-slate-500" x-text="'Model confidence: ' + route.confidence_pct + '%'"></span>
                </td>
                <td>
                    <span class="ah-badge" :class="getRiskTier(route.risk_score).badgeClass" x-text="route.risk_score + '/100 · ' + getRiskTier(route.risk_score).label"></span>
                </td>
                <td class="whitespace-nowrap">
                    <strong class="font-mono text-slate-900" x-text="formatDuration(route.duration_min)"></strong>
                    <span class="mt-0.5 block text-xs text-slate-500" x-text="timeDeltaLabel(route)"></span>
                </td>
                <td class="whitespace-nowrap font-mono text-slate-800" x-text="formatDistance(route.distance_km)"></td>
                <td class="whitespace-nowrap">
                    <strong class="font-mono text-slate-900" x-text="formatCurrency(route.estimated_fare)"></strong>
                    <span class="mt-0.5 block text-xs text-slate-500" x-text="fareDeltaLabel(route)"></span>
                </td>
                <td>
                    <div class="flex items-center gap-1.5 font-mono text-xs">
                        <span class="border border-slate-200 bg-white px-1.5 py-0.5" title="Road surface" x-text="'R:' + routeBreakdownValue(route, 'road_surface')"></span>
                        <span class="border border-slate-200 bg-white px-1.5 py-0.5" title="Lighting & visibility" x-text="'L:' + routeBreakdownValue(route, 'lighting_visibility')"></span>
                        <span class="border border-slate-200 bg-white px-1.5 py-0.5" title="Traffic conflicts" x-text="'T:' + routeBreakdownValue(route, 'traffic_conflicts')"></span>
                    </div>
                </td>
                <td class="text-right">
                    <div class="flex justify-end gap-3 whitespace-nowrap text-xs font-semibold">
                        <button
                            type="button"
                            class="text-slate-800 underline decoration-yellow-600 underline-offset-4"
                            @click="selectRoute(route.id)"
                            x-text="selectedRouteId === route.id ? 'Active' : 'Show on map'"
                        ></button>
                        <button
                            type="button"
                            class="text-slate-700 underline underline-offset-4 hover:text-slate-950"
                            @click="openRiskExplain(route.id)"
                        >
                            Explain risk
                        </button>
                        <a class="text-slate-950 underline decoration-yellow-600 underline-offset-4" :href="bookingUrlForRoute(route)">
                            Book ↗
                        </a>
                    </div>
                </td>
            </tr>
        </template>
    </x-ui.data-table>

    {{-- Risk Explainability Slide-Over Drawer --}}
    <x-ui.drawer name="route-risk-explain" eyebrow="ML risk explainability" title="Route risk breakdown" size="md">
        <template x-if="explainedRoute">
            <div class="space-y-5">
                <div class="border border-slate-200 bg-slate-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <strong class="text-base text-slate-900" x-text="explainedRoute.name"></strong>
                        <span class="ah-badge" :class="getRiskTier(explainedRoute.risk_score).badgeClass" x-text="explainedRoute.risk_score + '/100 · ' + getRiskTier(explainedRoute.risk_score).label"></span>
                    </div>
                    <p class="mt-2 text-xs leading-relaxed text-slate-600" x-text="explainedRoute.summary"></p>
                    <div class="mt-3 flex flex-wrap gap-4 font-mono text-xs text-slate-700">
                        <span x-text="formatDistance(explainedRoute.distance_km)"></span>
                        <span x-text="formatDuration(explainedRoute.duration_min)"></span>
                        <span x-text="formatCurrency(explainedRoute.estimated_fare)"></span>
                        <span x-text="'Confidence ' + explainedRoute.confidence_pct + '%'"></span>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Risk dimension scores (0–100)</h3>
                    <div class="mt-3 space-y-3">
                        <template x-for="dim in riskDimensions" :key="'exp-' + dim.key">
                            <div class="space-y-1">
                                <div class="flex justify-between text-xs">
                                    <span class="font-medium text-slate-700" x-text="dim.label"></span>
                                    <strong class="font-mono text-slate-900" x-text="routeBreakdownValue(explainedRoute, dim.key) + '/100'"></strong>
                                </div>
                                <div class="ah-risk-track">
                                    <div
                                        class="ah-risk-fill"
                                        :class="getRiskTier(routeBreakdownValue(explainedRoute, dim.key)).fillClass"
                                        :style="'width:' + routeBreakdownValue(explainedRoute, dim.key) + '%'"
                                    ></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">Key route factors</h3>
                    <ul class="mt-2 space-y-2 text-sm text-slate-700">
                        <template x-for="factor in explainedRoute.factors" :key="'exp-f-' + factor">
                            <li class="flex items-center gap-2 border border-slate-200 bg-white px-3 py-2 text-xs">
                                <span class="h-2 w-2 shrink-0 bg-yellow-500"></span>
                                <span x-text="factor"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                <div class="ah-alert tone-info text-xs">
                    Model estimates (<span class="font-mono" x-text="modelVersion"></span>) are indicative only based on available winter road and incident data, and do not guarantee passenger safety.
                </div>
            </div>
        </template>

        <x-slot:footer>
            <button type="button" class="ah-btn ah-btn-secondary" @click="$dispatch('close-drawer', 'route-risk-explain')">Close</button>
            @if (Auth::check() && Auth::user()->isDriver())
                <a class="ah-btn ah-btn-primary" href="{{ route('driver.dashboard') }}">
                    Back to my trips ↗
                </a>
            @else
                <a
                    class="ah-btn ah-btn-primary"
                    x-show="explainedRoute"
                    :href="explainedRoute ? bookingUrlForRoute(explainedRoute) : '#'"
                >
                    Book this route ↗
                </a>
            @endif
        </x-slot:footer>
    </x-ui.drawer>
</section>
