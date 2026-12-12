<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Business analytics</h2>
            <a class="ah-btn ah-btn-secondary" href="{{ route('admin.reports.index') }}">Operations report</a>
        </div>
    </x-slot>

    <div
        class="ah-page"
        x-data="ahAnalyticsDashboard(@js($datasets), @js($initialRange))"
    >
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Business intelligence · Phase 2"
                title="Analytics dashboard &amp; charts"
                subtitle="Monitor Oulu booking growth, revenue trends, vehicle-class mix, driver reliability, and ML safe-routing risk distribution."
                :breadcrumbs="[
                    ['label' => 'Admin', 'url' => route('admin.dashboard')],
                    ['label' => 'Reports', 'url' => route('admin.reports.index')],
                    ['label' => 'Business analytics'],
                ]"
            >
                <x-slot:actions>
                    <button type="button" class="ah-btn ah-btn-secondary text-xs" @click="syncFromApi()" :disabled="loading">
                        <span x-show="!loading">Refresh from API</span>
                        <span x-show="loading">Syncing...</span>
                    </button>
                    <button type="button" class="ah-btn ah-btn-primary text-xs" @click="exportCsv()">
                        Export CSV ↓
                    </button>
                </x-slot:actions>
            </x-ui.page-header>

            {{-- Time-Range Toolbar --}}
            <section class="ah-card p-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Analytics time range">
                        <button type="button" class="ah-btn text-xs" :class="range === '7d' ? 'ah-btn-dark' : 'ah-btn-secondary'" :aria-pressed="(range === '7d').toString()" @click="setRange('7d')">Last 7 days</button>
                        <button type="button" class="ah-btn text-xs" :class="range === '30d' ? 'ah-btn-dark' : 'ah-btn-secondary'" :aria-pressed="(range === '30d').toString()" @click="setRange('30d')">Last 30 days</button>
                        <button type="button" class="ah-btn text-xs" :class="range === '90d' ? 'ah-btn-dark' : 'ah-btn-secondary'" :aria-pressed="(range === '90d').toString()" @click="setRange('90d')">Last 90 days</button>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                        <span class="ah-badge ah-badge-neutral font-mono" x-text="dataSource === 'api' ? 'Live Analytics API' : 'Sample Aggregation'"></span>
                        <span>Active window: <strong class="text-slate-900" x-text="activeData.label"></strong></span>
                    </div>
                </div>
            </section>

            {{-- Executive KPI Strip --}}
            <div class="ah-kpi-grid ah-kpi-cols-4">
                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Completed revenue</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value" x-text="formatCurrency(activeData.kpis.revenue)"></strong>
                        <span class="ah-badge ah-badge-success" x-text="activeData.kpis.revenue_delta"></span>
                    </div>
                    <p class="ah-kpi-meta">Gross fare revenue across Oulu fleet</p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Total bookings</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value" x-text="activeData.kpis.bookings.toLocaleString()"></strong>
                        <span class="ah-badge ah-badge-success" x-text="activeData.kpis.bookings_delta"></span>
                    </div>
                    <p class="ah-kpi-meta" x-text="activeData.kpis.completion_rate + '% trip completion rate'"></p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Average fare / trip</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value tone-info" x-text="formatCurrency(activeData.kpis.avg_fare)"></strong>
                        <span class="ah-badge ah-badge-info" x-text="activeData.kpis.avg_fare_delta"></span>
                    </div>
                    <p class="ah-kpi-meta">Includes airport &amp; multi-stop tours</p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Fleet utilization &amp; avg risk</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value tone-success" x-text="activeData.kpis.utilization_pct + '%'"></strong>
                        <span class="ah-badge" :class="getRiskTier(activeData.kpis.avg_risk_score).badgeClass" x-text="'Avg risk ' + activeData.kpis.avg_risk_score"></span>
                    </div>
                    <p class="ah-kpi-meta" x-text="activeData.kpis.active_fleet + ' active vehicles tracked'"></p>
                </article>
            </div>

            {{-- ROW 1: Primary Trend Chart + Status Donut --}}
            <div class="ah-chart-grid cols-wide-side">
                <x-ui.card
                    eyebrow="Trend performance"
                    title="Revenue &amp; booking volume over time"
                    subtitle="Hover or focus any period point to inspect exact revenue, bookings, and winter route risk."
                >
                    <x-slot:actions>
                        <div class="flex gap-1.5" role="group" aria-label="Trend chart metric">
                            <button type="button" class="border px-2.5 py-1 text-xs font-semibold" :class="trendMetric === 'revenue' ? 'border-slate-900 bg-slate-900 text-yellow-300' : 'border-slate-300 bg-white text-slate-700'" @click="trendMetric = 'revenue'">Revenue (€)</button>
                            <button type="button" class="border px-2.5 py-1 text-xs font-semibold" :class="trendMetric === 'bookings' ? 'border-slate-900 bg-slate-900 text-yellow-300' : 'border-slate-300 bg-white text-slate-700'" @click="trendMetric = 'bookings'">Bookings</button>
                        </div>
                    </x-slot:actions>

                    {{-- Interactive Inspection Banner --}}
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs" aria-live="polite">
                        <div class="flex flex-wrap items-center gap-3">
                            <strong class="font-mono text-slate-900" x-text="inspectedPoint?.date"></strong>
                            <span>Revenue: <strong class="font-mono text-slate-900" x-text="formatCurrency(inspectedPoint?.revenue)"></strong></span>
                            <span>Bookings: <strong class="font-mono text-slate-900" x-text="inspectedPoint?.bookings"></strong> (<span x-text="inspectedPoint?.completed"></span> completed)</span>
                        </div>
                        <span class="ah-badge" :class="getRiskTier(inspectedPoint?.avg_risk || 0).badgeClass" x-text="'Avg risk ' + (inspectedPoint?.avg_risk || 0) + '/100'"></span>
                    </div>

                    {{-- Responsive SVG Area + Bar Chart --}}
                    <div class="w-full overflow-x-auto">
                        <svg class="ah-svg-chart" viewBox="0 0 640 240" role="img" :aria-label="'Trend chart showing ' + trendMetric + ' for ' + activeData.label">
                            {{-- Horizontal Grid Lines --}}
                            <template x-for="tick in yAxisTicks" :key="'tick-' + tick.y">
                                <g>
                                    <line x1="48" :y1="tick.y" x2="624" :y2="tick.y" stroke="#e2e8f0" stroke-width="1" />
                                    <text x="42" :y="tick.y + 4" text-anchor="end" fill="#64748b" font-size="10" font-family="monospace" x-text="tick.label"></text>
                                </g>
                            </template>

                            {{-- Shaded Area Fill --}}
                            <path :d="trendAreaPath" fill="rgba(245, 223, 0, 0.24)" />

                            {{-- Bars + Points --}}
                            <template x-for="(pt, idx) in trendPoints" :key="'pt-' + idx">
                                <g
                                    class="cursor-pointer"
                                    tabindex="0"
                                    @mouseenter="hoveredIndex = idx"
                                    @focus="hoveredIndex = idx"
                                >
                                    <rect
                                        :x="pt.x - 14"
                                        :y="pt.y"
                                        width="28"
                                        :height="Math.max(4, 200 - pt.y)"
                                        :fill="hoveredIndex === idx ? '#11110f' : '#18313a'"
                                        :opacity="hoveredIndex === idx ? 0.92 : 0.22"
                                    />
                                    <circle
                                        :cx="pt.x"
                                        :cy="pt.y"
                                        :r="hoveredIndex === idx ? 6 : 4"
                                        :fill="hoveredIndex === idx ? '#f5df00' : '#11110f'"
                                        stroke="#11110f"
                                        stroke-width="2"
                                    />
                                    <text :x="pt.x" y="222" text-anchor="middle" fill="#475569" font-size="10" font-family="monospace" x-text="pt.date"></text>
                                </g>
                            </template>

                            {{-- Crisp Trend Line --}}
                            <path :d="trendLinePath" fill="none" stroke="#11110f" stroke-width="2.5" />
                        </svg>
                    </div>
                </x-ui.card>

                {{-- Booking Status Mix Donut Chart --}}
                <x-ui.card eyebrow="Order fulfillment" title="Booking status mix" subtitle="Share of rides across operational lifecycle states.">
                    <div class="flex flex-col items-center gap-5 sm:flex-row lg:flex-col xl:flex-row">
                        <svg width="156" height="156" viewBox="0 0 160 160" role="img" aria-label="Donut chart of booking status mix">
                            <circle cx="80" cy="80" r="56" fill="none" stroke="#f1f5f9" stroke-width="20" />
                            <template x-for="seg in donutSegments" :key="seg.label">
                                <circle
                                    cx="80"
                                    cy="80"
                                    r="56"
                                    fill="none"
                                    :stroke="seg.color"
                                    stroke-width="20"
                                    :stroke-dasharray="seg.dashArray"
                                    :stroke-dashoffset="seg.dashOffset"
                                    transform="rotate(-90 80 80)"
                                />
                            </template>
                            <text x="80" y="76" text-anchor="middle" fill="#171714" font-size="20" font-weight="700" font-family="monospace" x-text="statusTotal"></text>
                            <text x="80" y="94" text-anchor="middle" fill="#64748b" font-size="10" font-weight="600">BOOKINGS</text>
                        </svg>

                        <ul class="w-full flex-1 space-y-2.5 text-xs">
                            <template x-for="seg in donutSegments" :key="'leg-' + seg.label">
                                <li class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2 last:border-0">
                                    <span class="flex items-center gap-2 font-medium text-slate-700">
                                        <span class="inline-block h-2.5 w-2.5 shrink-0" :style="'background:' + seg.color"></span>
                                        <span x-text="seg.label"></span>
                                    </span>
                                    <span class="font-mono font-semibold text-slate-900" x-text="seg.count + ' (' + seg.pct + '%)'"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </x-ui.card>
            </div>

            {{-- ROW 2: Vehicle Class Revenue + ML Safe-Routing Risk Distribution --}}
            <div class="ah-chart-grid cols-two">
                <x-ui.card eyebrow="Fleet mix" title="Revenue by vehicle class" subtitle="Completed revenue share and trip volume per fleet category.">
                    <div class="space-y-4">
                        <template x-for="vc in activeData.vehicle_classes" :key="vc.name">
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <strong class="text-slate-900" x-text="vc.name"></strong>
                                    <span class="font-mono text-slate-700">
                                        <strong class="text-slate-900" x-text="formatCurrency(vc.revenue)"></strong>
                                        · <span x-text="vc.trips + ' trips (' + vc.share_pct + '%)'"></span>
                                    </span>
                                </div>
                                <div class="h-2.5 w-full bg-slate-100">
                                    <div class="h-full bg-slate-900" :style="'width:' + vc.share_pct + '%'"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </x-ui.card>

                <x-ui.card eyebrow="Safe-routing telemetry" title="ML route risk distribution" subtitle="Proportion of evaluated Oulu trips falling in each indicative risk tier.">
                    <div class="space-y-4">
                        <div class="ah-stacked-bar" role="img" aria-label="Stacked bar chart of route risk distribution">
                            <template x-for="item in activeData.risk_distribution" :key="'stack-' + item.tier">
                                <div
                                    class="ah-stacked-seg"
                                    :style="'width:' + item.pct + '%; background:' + tierColor(item.tier)"
                                    :title="item.label + ': ' + item.pct + '%'"
                                ></div>
                            </template>
                        </div>

                        <div class="grid gap-2.5 sm:grid-cols-2">
                            <template x-for="item in activeData.risk_distribution" :key="'rd-' + item.tier">
                                <div class="flex items-center justify-between border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                                    <span class="flex items-center gap-2 font-medium text-slate-800">
                                        <span class="inline-block h-2.5 w-2.5" :style="'background:' + tierColor(item.tier)"></span>
                                        <span x-text="item.label"></span>
                                    </span>
                                    <strong class="font-mono text-slate-900" x-text="item.trips + ' (' + item.pct + '%)'"></strong>
                                </div>
                            </template>
                        </div>

                        <p class="m-0 text-[11px] text-slate-500">
                            Based on indicative ML model risk outputs logged for Oulu corridors; does not guarantee personal safety.
                        </p>
                    </div>
                </x-ui.card>
            </div>

            {{-- ROW 3: Top Oulu Corridors & Driver Performance Leaderboard --}}
            <div class="ah-chart-grid cols-two">
                <x-ui.data-table caption="Top Oulu taxi corridors by trip volume and revenue" label="Top corridors table" minWidth="480px">
                    <x-slot:toolbar>
                        <div class="ah-card-header">
                            <div>
                                <p class="ah-eyebrow mb-0.5">Demand hotspots</p>
                                <h2 class="ah-card-title">Top Oulu corridors</h2>
                            </div>
                            <a href="{{ route('safe-routing.index') }}" class="text-xs font-semibold text-slate-800 underline decoration-yellow-600 underline-offset-4">Inspect map ↗</a>
                        </div>
                    </x-slot:toolbar>
                    <x-slot:head>
                        <tr>
                            <th scope="col">Corridor</th>
                            <th scope="col">Trips</th>
                            <th scope="col">Revenue</th>
                            <th scope="col">Avg risk</th>
                        </tr>
                    </x-slot:head>
                    <template x-for="row in activeData.top_corridors" :key="row.corridor">
                        <tr>
                            <td>
                                <strong class="block text-slate-900" x-text="row.corridor"></strong>
                                <span class="text-xs text-slate-500" x-text="'Avg fare ' + formatCurrency(row.avg_fare)"></span>
                            </td>
                            <td class="font-mono font-semibold text-slate-900" x-text="row.trips"></td>
                            <td class="whitespace-nowrap font-mono font-semibold text-slate-900" x-text="formatCurrency(row.revenue)"></td>
                            <td>
                                <span class="ah-badge" :class="getRiskTier(row.avg_risk).badgeClass" x-text="row.avg_risk + '/100'"></span>
                            </td>
                        </tr>
                    </template>
                </x-ui.data-table>

                <x-ui.data-table caption="Driver performance leaderboard by completed trips and reliability" label="Driver leaderboard table" minWidth="480px">
                    <x-slot:toolbar>
                        <div class="ah-card-header">
                            <div>
                                <p class="ah-eyebrow mb-0.5">Operations reliability</p>
                                <h2 class="ah-card-title">Driver performance</h2>
                            </div>
                            <a href="{{ route('admin.drivers.index') }}" class="text-xs font-semibold text-slate-800 underline decoration-yellow-600 underline-offset-4">Manage roster ↗</a>
                        </div>
                    </x-slot:toolbar>
                    <x-slot:head>
                        <tr>
                            <th scope="col">Driver</th>
                            <th scope="col">Trips</th>
                            <th scope="col">Revenue</th>
                            <th scope="col">On-time / Rating</th>
                        </tr>
                    </x-slot:head>
                    <template x-for="drv in activeData.drivers" :key="drv.code">
                        <tr>
                            <td>
                                <strong class="block text-slate-900" x-text="drv.name"></strong>
                                <span class="text-xs text-slate-500" x-text="drv.code + ' · ' + drv.vehicle"></span>
                            </td>
                            <td class="font-mono font-semibold text-slate-900" x-text="drv.trips"></td>
                            <td class="whitespace-nowrap font-mono font-semibold text-slate-900" x-text="formatCurrency(drv.revenue)"></td>
                            <td class="whitespace-nowrap text-xs">
                                <strong class="text-emerald-800" x-text="drv.on_time + '%'"></strong>
                                <span class="mx-1 text-slate-400">·</span>
                                <strong class="text-slate-900" x-text="drv.rating.toFixed(1) + ' ★'"></strong>
                            </td>
                        </tr>
                    </template>
                </x-ui.data-table>
            </div>
        </div>
    </div>
</x-app-layout>
