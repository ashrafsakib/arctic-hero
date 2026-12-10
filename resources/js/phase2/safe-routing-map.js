/**
 * Arctic Hero Phase 2 — Task 5: Safe-Routing Map Visualization Engine
 * Powered by Leaflet 1.9 + Alpine.js with live/sample ML API integration.
 */

import {
    fetchPhase2Endpoint,
    formatCurrency,
    formatDistance,
    formatDuration,
    getRiskTier,
    notifyToast,
} from './api-client';

function haversineKm(lat1, lng1, lat2, lng2) {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLng = toRad(lng2 - lng1);
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
    return Math.max(1.2, 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)) * 1.25);
}

function interpolatePoint(a, b, t, offsetLat = 0, offsetLng = 0) {
    const curve = Math.sin(Math.PI * t);
    return [
        Number((a.lat + (b.lat - a.lat) * t + offsetLat * curve).toFixed(5)),
        Number((a.lng + (b.lng - a.lng) * t + offsetLng * curve).toFixed(5)),
    ];
}

function synthesizeCorridorRoutes(origin, destination, timeWindow, preference) {
    const baseKm = haversineKm(origin.lat, origin.lng, destination.lat, destination.lng);
    const timeDelta = timeWindow === 'night' ? 14 : timeWindow === 'evening' ? 6 : 0;

    const specs = [
        {
            id: 'route-safe',
            name: `Recommended Safe Corridor (${origin.name} → ${destination.name})`,
            tag: 'Lowest risk',
            distFactor: 1.08,
            speedKmh: 38,
            baseRisk: 16 + timeDelta,
            offset: [0.009, 0.014],
            confidence_pct: 91,
            summary: 'Primary winter-maintained arterial corridor with full street lighting and lowest historical incident density.',
            factors: ['Salted primary arterials', 'Full street lighting', 'Low intersection conflict score'],
            segNotes: [
                'Clear urban departure stretch with fresh sanding.',
                'Well-lit main corridor with priority snow clearing.',
                'Smooth approach corridor with steady winter grip.',
            ],
        },
        {
            id: 'route-balanced',
            name: `Direct Express Route (${origin.name} → ${destination.name})`,
            tag: 'Fastest ETA',
            distFactor: 0.96,
            speedKmh: 43,
            baseRisk: 39 + timeDelta,
            offset: [-0.004, -0.006],
            confidence_pct: 86,
            summary: 'Shortest travel time, crossing exposed open stretches with moderate wind-drift sensitivity.',
            factors: ['Shorter distance & ETA', 'Exposed open-road wind gusts', '2 higher-density junctions'],
            segNotes: [
                'Moderate commuter traffic near central junction.',
                'Exposed stretch with intermittent drifting snow.',
                'Standard winter road surface on final approach.',
            ],
        },
        {
            id: 'route-alt',
            name: `Secondary Perimeter Bypass (${origin.name} → ${destination.name})`,
            tag: 'Higher risk',
            distFactor: 1.18,
            speedKmh: 35,
            baseRisk: 62 + timeDelta,
            offset: [-0.015, -0.02],
            confidence_pct: 83,
            summary: 'Lower-priority perimeter roads with heavier freight traffic and localized black-ice advisories.',
            factors: ['Black-ice advisory zone', 'Lower plowing priority', 'Unlit secondary bends'],
            segNotes: [
                'Heavy vehicle rutting on perimeter connector.',
                'Elevated slipperiness reported on unlit bend.',
                'Moderate visibility approaching destination.',
            ],
        },
    ];

    const built = specs.map((spec) => {
        const distanceKm = Number((baseKm * spec.distFactor).toFixed(1));
        const durationMin = Math.max(6, Math.ceil((distanceKm / spec.speedKmh) * 60));
        const estimatedFare = Number((6.5 + distanceKm * 1.85 + durationMin * 0.25).toFixed(2));
        const riskScore = Math.min(95, Math.max(8, spec.baseRisk));

        const p0 = interpolatePoint(origin, destination, 0, spec.offset[0], spec.offset[1]);
        const p1 = interpolatePoint(origin, destination, 0.33, spec.offset[0], spec.offset[1]);
        const p2 = interpolatePoint(origin, destination, 0.66, spec.offset[0], spec.offset[1]);
        const p3 = interpolatePoint(origin, destination, 1, spec.offset[0], spec.offset[1]);

        const segLen = Number((distanceKm / 3).toFixed(1));
        return {
            id: spec.id,
            name: spec.name,
            tag: spec.tag,
            recommended: false,
            distance_km: distanceKm,
            duration_min: durationMin,
            estimated_fare: estimatedFare,
            risk_score: riskScore,
            risk_level: getRiskTier(riskScore).key,
            confidence_pct: spec.confidence_pct,
            risk_breakdown: {
                road_surface: Math.min(96, Math.max(8, riskScore + 5)),
                lighting_visibility: Math.min(96, Math.max(6, riskScore + (timeWindow === 'night' ? 10 : -4))),
                traffic_conflicts: Math.min(96, Math.max(10, riskScore - 3)),
                historical_incidents: Math.min(96, Math.max(8, riskScore + 2)),
            },
            summary: spec.summary,
            factors: spec.factors,
            segments: [
                {
                    id: `${spec.id}-1`,
                    name: `${origin.name} Departure Corridor`,
                    length_km: segLen,
                    risk_score: Math.max(8, riskScore - 5),
                    note: spec.segNotes[0],
                    coordinates: [p0, p1],
                },
                {
                    id: `${spec.id}-2`,
                    name: 'Mid-Corridor Arterial Stretch',
                    length_km: segLen,
                    risk_score: Math.min(96, riskScore + 8),
                    note: spec.segNotes[1],
                    coordinates: [p1, p2],
                },
                {
                    id: `${spec.id}-3`,
                    name: `${destination.name} Approach`,
                    length_km: Math.max(0.5, Number((distanceKm - segLen * 2).toFixed(1))),
                    risk_score: Math.max(10, riskScore - 2),
                    note: spec.segNotes[2],
                    coordinates: [p2, p3],
                },
            ],
        };
    });

    if (preference === 'fastest') {
        built.sort((a, b) => a.duration_min - b.duration_min);
    } else if (preference === 'balanced') {
        built.sort((a, b) => a.risk_score * 0.6 + a.duration_min - (b.risk_score * 0.6 + b.duration_min));
    } else {
        built.sort((a, b) => a.risk_score - b.risk_score);
    }

    if (built[0]) built[0].recommended = true;
    return built;
}

export function registerSafeRoutingComponents(Alpine) {
    Alpine.data('ahSafeRoutingMap', (locations = [], initialPayload = {}, presets = [], bookingBaseUrl = '/booking') => ({
        locations,
        presets,
        bookingBaseUrl,

        originName: locations[0]?.name || 'Oulu Market Square',
        destinationName: locations[1]?.name || 'Oulu Airport (OUL)',
        timeWindow: 'evening',
        preference: 'safest',
        loading: false,

        dataSource: initialPayload.source || 'sample',
        modelVersion: initialPayload.model_version || 'arctic-risk-v0.9-sample',
        evaluatedAt: initialPayload.evaluated_at || '',
        weather: initialPayload.weather_context || {
            temperature_c: -7,
            condition: 'Light snow',
            visibility_km: 6.5,
        },
        hazardZones: initialPayload.hazard_zones || [],
        routes: initialPayload.routes || [],
        selectedRouteId: initialPayload.routes?.[0]?.id || null,
        focusedSegmentId: null,
        comparisonChartMode: 'overall',
        explainedRouteId: null,

        riskDimensions: [
            { key: 'road_surface', label: 'Road surface & winter traction' },
            { key: 'lighting_visibility', label: 'Lighting & visibility' },
            { key: 'traffic_conflicts', label: 'Traffic & intersection conflicts' },
            { key: 'historical_incidents', label: 'Historical winter incidents' },
        ],

        layers: {
            alternatives: true,
            segmentColors: true,
            hazards: true,
            stops: true,
        },

        map: null,
        layerGroups: {
            routes: null,
            endpoints: null,
            hazards: null,
            stops: null,
        },
        segmentLayers: {},
        hazardMarkers: {},

        getRiskTier,
        formatCurrency,
        formatDistance,
        formatDuration,

        init() {
            const bootMap = () => {
                if (!window.L) {
                    setTimeout(bootMap, 120);
                    return;
                }
                const el = document.getElementById('safe-routing-map');
                if (!el || this.map) return;

                this.map = window.L.map(el).setView([64.978, 25.425], 12);
                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19,
                }).addTo(this.map);

                this.layerGroups.routes = window.L.layerGroup().addTo(this.map);
                this.layerGroups.endpoints = window.L.layerGroup().addTo(this.map);
                this.layerGroups.hazards = window.L.layerGroup().addTo(this.map);
                this.layerGroups.stops = window.L.layerGroup().addTo(this.map);

                this.renderMapLayers();
                this.fitActiveRoute();
            };

            this.$nextTick(bootMap);
        },

        get selectedRoute() {
            return this.routes.find((r) => r.id === this.selectedRouteId) || this.routes[0] || null;
        },

        get explainedRoute() {
            return this.routes.find((r) => r.id === this.explainedRouteId) || this.selectedRoute;
        },

        get safestRoute() {
            if (!this.routes.length) return null;
            return [...this.routes].sort((a, b) => a.risk_score - b.risk_score)[0];
        },

        get fastestRoute() {
            if (!this.routes.length) return null;
            return [...this.routes].sort((a, b) => a.duration_min - b.duration_min)[0];
        },

        get cheapestRoute() {
            if (!this.routes.length) return null;
            return [...this.routes].sort((a, b) => a.estimated_fare - b.estimated_fare)[0];
        },

        get maxDurationMin() {
            return Math.max(1, ...this.routes.map((r) => Number(r.duration_min) || 0));
        },

        get tradeoffSummary() {
            if (!this.safestRoute || !this.fastestRoute) return null;
            const riskSaved = Math.max(0, this.fastestRoute.risk_score - this.safestRoute.risk_score);
            const riskReductionPct = this.fastestRoute.risk_score > 0
                ? Math.round((riskSaved / this.fastestRoute.risk_score) * 100)
                : 0;
            const extraMin = Math.max(0, this.safestRoute.duration_min - this.fastestRoute.duration_min);
            const fareDiff = Number((this.safestRoute.estimated_fare - this.fastestRoute.estimated_fare).toFixed(2));
            return { riskSaved, riskReductionPct, extraMin, fareDiff };
        },

        get peakSegmentInfo() {
            let peak = null;
            this.routes.forEach((route) => {
                (route.segments || []).forEach((seg) => {
                    if (!peak || seg.risk_score > peak.risk_score) {
                        peak = { ...seg, routeName: route.name, routeId: route.id };
                    }
                });
            });
            return peak;
        },

        routeBreakdownValue(route, key) {
            return Number(route?.risk_breakdown?.[key] ?? route?.risk_score ?? 0);
        },

        timeDeltaLabel(route) {
            if (!this.fastestRoute) return '';
            const diff = Number(route.duration_min) - Number(this.fastestRoute.duration_min);
            return diff <= 0 ? 'Fastest' : `+${diff} min`;
        },

        fareDeltaLabel(route) {
            if (!this.cheapestRoute) return '';
            const diff = Number(route.estimated_fare) - Number(this.cheapestRoute.estimated_fare);
            return diff <= 0.01 ? 'Lowest fare' : `+€${diff.toFixed(2)}`;
        },

        openRiskExplain(routeId) {
            const match = this.routes.find((r) => r.id === routeId) || this.selectedRoute;
            if (!match) return;
            this.explainedRouteId = match.id;
            window.ArcticHeroUI.openDrawer('route-risk-explain', {
                title: `Risk profile · ${match.tag}`,
            });
        },

        findLocationByName(name) {
            return this.locations.find((loc) => loc.name === name) || this.locations[0];
        },

        bookingUrlForRoute(route) {
            const origin = this.findLocationByName(this.originName);
            const destination = this.findLocationByName(this.destinationName);
            const params = new URLSearchParams({
                pickup_address: origin?.address || this.originName,
                destination_address: destination?.address || this.destinationName,
                safe_route: route.id,
            });
            return `${this.bookingBaseUrl}?${params.toString()}`;
        },

        swapEndpoints() {
            const prev = this.originName;
            this.originName = this.destinationName;
            this.destinationName = prev;
            this.evaluateRoutes();
        },

        applyPreset(preset) {
            const hasOrigin = this.locations.some((l) => l.name === preset.origin);
            const hasDest = this.locations.some((l) => l.name === preset.destination);
            if (hasOrigin) this.originName = preset.origin;
            if (hasDest) this.destinationName = preset.destination;
            this.evaluateRoutes();
        },

        selectRoute(routeId) {
            this.selectedRouteId = routeId;
            this.focusedSegmentId = null;
            this.renderMapLayers();
            this.fitActiveRoute();
        },

        async evaluateRoutes() {
            if (this.originName === this.destinationName) {
                notifyToast('Choose two different Oulu stops to evaluate safe routes.');
                return;
            }

            const origin = this.findLocationByName(this.originName);
            const destination = this.findLocationByName(this.destinationName);
            this.loading = true;

            const result = await fetchPhase2Endpoint(
                '/api/safe-routing/evaluate',
                {
                    method: 'POST',
                    body: JSON.stringify({
                        origin,
                        destination,
                        time_window: this.timeWindow,
                        preference: this.preference,
                    }),
                },
                () => ({
                    routes: synthesizeCorridorRoutes(origin, destination, this.timeWindow, this.preference),
                    evaluated_at: new Date().toTimeString().slice(0, 5),
                })
            );

            this.dataSource = result.source === 'api' ? 'api' : 'sample';
            if (result.data?.routes?.length) {
                this.routes = result.data.routes;
                this.selectedRouteId = this.routes[0].id;
                this.focusedSegmentId = null;
            }
            if (result.data?.evaluated_at) {
                this.evaluatedAt = result.data.evaluated_at;
            }

            this.loading = false;
            this.renderMapLayers();
            this.fitActiveRoute();
            notifyToast(`Evaluated ${this.routes.length} routes from ${origin.name} to ${destination.name}.`);
        },

        renderMapLayers() {
            if (!this.map || !window.L) return;

            this.layerGroups.routes.clearLayers();
            this.layerGroups.endpoints.clearLayers();
            this.layerGroups.hazards.clearLayers();
            this.layerGroups.stops.clearLayers();
            this.segmentLayers = {};
            this.hazardMarkers = {};

            // 1. Render unselected alternative routes first (dashed, clickable)
            if (this.layers.alternatives) {
                this.routes
                    .filter((r) => r.id !== this.selectedRouteId)
                    .forEach((route) => {
                        const allCoords = (route.segments || []).flatMap((seg) => seg.coordinates || []);
                        if (allCoords.length < 2) return;
                        const poly = window.L.polyline(allCoords, {
                            color: '#475569',
                            weight: 4,
                            opacity: 0.55,
                            dashArray: '8 7',
                        }).addTo(this.layerGroups.routes);

                        poly.bindTooltip(`${route.name} · Risk ${route.risk_score}/100`, { sticky: true });
                        poly.on('click', () => this.selectRoute(route.id));
                    });
            }

            // 2. Render selected route (segment-by-segment risk colors)
            const active = this.selectedRoute;
            if (active && active.segments?.length) {
                const overallColor = getRiskTier(active.risk_score).color;

                active.segments.forEach((seg) => {
                    if (!seg.coordinates || seg.coordinates.length < 2) return;
                    const segColor = this.layers.segmentColors ? getRiskTier(seg.risk_score).color : overallColor;
                    const isFocused = this.focusedSegmentId === seg.id;

                    // High-contrast casing underline
                    window.L.polyline(seg.coordinates, {
                        color: '#11110f',
                        weight: isFocused ? 11 : 8,
                        opacity: 0.75,
                    }).addTo(this.layerGroups.routes);

                    const line = window.L.polyline(seg.coordinates, {
                        color: segColor,
                        weight: isFocused ? 7 : 5,
                        opacity: 1,
                    }).addTo(this.layerGroups.routes);

                    line.bindPopup(
                        `<strong>${seg.name}</strong><br>Risk score: <b>${seg.risk_score}/100</b> (${getRiskTier(seg.risk_score).label})<br>${seg.note}`
                    );
                    this.segmentLayers[seg.id] = line;
                });

                // Endpoints A & B
                const firstSeg = active.segments[0];
                const lastSeg = active.segments[active.segments.length - 1];
                const startPt = firstSeg.coordinates[0];
                const endPt = lastSeg.coordinates[lastSeg.coordinates.length - 1];

                if (startPt) {
                    window.L.circleMarker(startPt, {
                        radius: 9,
                        color: '#11110f',
                        weight: 3,
                        fillColor: '#f5df00',
                        fillOpacity: 1,
                    })
                        .bindPopup(`<strong>Pickup: ${this.originName}</strong>`)
                        .addTo(this.layerGroups.endpoints);
                }
                if (endPt) {
                    window.L.circleMarker(endPt, {
                        radius: 9,
                        color: '#ffffff',
                        weight: 3,
                        fillColor: '#18313a',
                        fillOpacity: 1,
                    })
                        .bindPopup(`<strong>Destination: ${this.destinationName}</strong>`)
                        .addTo(this.layerGroups.endpoints);
                }
            }

            // 3. Winter hazard markers
            if (this.layers.hazards) {
                this.hazardZones.forEach((hz) => {
                    const tier = getRiskTier(hz.risk_score);
                    const marker = window.L.circleMarker([hz.lat, hz.lng], {
                        radius: 10,
                        color: '#11110f',
                        weight: 2,
                        fillColor: tier.color,
                        fillOpacity: 0.85,
                    }).addTo(this.layerGroups.hazards);

                    marker.bindPopup(
                        `<strong>${hz.title}</strong><br>Risk index: <b>${hz.risk_score}/100</b><br>${hz.advisory}`
                    );
                    this.hazardMarkers[hz.id] = marker;
                });
            }

            // 4. Oulu stops layer
            if (this.layers.stops) {
                this.locations.forEach((loc) => {
                    window.L.circleMarker([loc.lat, loc.lng], {
                        radius: 5,
                        color: '#11110f',
                        weight: 1.5,
                        fillColor: '#ffffff',
                        fillOpacity: 0.9,
                    })
                        .bindTooltip(loc.name)
                        .addTo(this.layerGroups.stops);
                });
            }
        },

        fitActiveRoute() {
            if (!this.map || !window.L || !this.selectedRoute) return;
            const coords = (this.selectedRoute.segments || []).flatMap((seg) => seg.coordinates || []);
            if (coords.length >= 2) {
                this.map.fitBounds(window.L.latLngBounds(coords), { padding: [45, 45], maxZoom: 14, animate: true });
            }
        },

        focusSegment(segment) {
            this.focusedSegmentId = segment.id;
            this.renderMapLayers();
            const line = this.segmentLayers[segment.id];
            if (line && this.map) {
                this.map.fitBounds(line.getBounds(), { padding: [60, 60], maxZoom: 14, animate: true });
                line.openPopup();
            }
        },

        focusHazard(hazard) {
            if (!this.layers.hazards) {
                this.layers.hazards = true;
                this.renderMapLayers();
            }
            const marker = this.hazardMarkers[hazard.id];
            if (marker && this.map) {
                this.map.setView([hazard.lat, hazard.lng], 14, { animate: true });
                marker.openPopup();
            }
        },
    }));
}
