/**
 * Arctic Hero Phase 2 — Task 7: Multi-Stop Tourist Journey Planner Engine
 */

import {
    formatCurrency,
    formatDistance,
    formatDuration,
    getRiskTier,
    notifyToast,
} from './api-client';

function roadDistanceKm(a, b) {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const dLat = toRad(b.lat - a.lat);
    const dLng = toRad(b.lng - a.lng);
    const val =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(a.lat)) * Math.cos(toRad(b.lat)) * Math.sin(dLng / 2) ** 2;
    return Math.max(0.8, Number((6371 * 2 * Math.atan2(Math.sqrt(val), Math.sqrt(1 - val)) * 1.25).toFixed(1)));
}

function estimateLegRisk(from, to, distanceKm) {
    const coastal = /nallikari|airport|harbour/i.test(`${from.name} ${to.name}`);
    const base = coastal ? 28 : 16;
    const lengthFactor = Math.min(20, Math.round(distanceKm * 0.9));
    return Math.min(82, Math.max(12, base + lengthFactor));
}

function parseMinutes(hhmm) {
    const [h = 10, m = 0] = String(hhmm || '10:00').split(':').map(Number);
    return h * 60 + m;
}

function formatClock(totalMinutes) {
    const wrapped = ((Math.round(totalMinutes) % 1440) + 1440) % 1440;
    const h = String(Math.floor(wrapped / 60)).padStart(2, '0');
    const m = String(wrapped % 60).padStart(2, '0');
    return `${h}:${m}`;
}

export function registerJourneyPlannerComponents(Alpine) {
    Alpine.data('ahJourneyPlanner', (attractions = [], vehicleTypes = [], presetTours = [], bookingBaseUrl = '/booking') => ({
        attractions,
        vehicleTypes,
        presetTours,
        bookingBaseUrl,

        startTime: '10:00',
        passengers: 2,
        vehicleTypeId: vehicleTypes[0]?.id || 1,
        roundTrip: true,
        selectedCategory: 'All',
        activePresetId: presetTours[0]?.id || null,
        pinMode: false,
        customCounter: 1,

        stops: [],

        map: null,
        routeLayer: null,
        markerLayer: null,

        getRiskTier,
        formatCurrency,
        formatDistance,
        formatDuration,

        init() {
            if (this.presetTours[0]) {
                this.applyPresetTour(this.presetTours[0], true);
            }

            const bootMap = () => {
                if (!window.L) {
                    setTimeout(bootMap, 120);
                    return;
                }
                const el = document.getElementById('journey-planner-map');
                if (!el || this.map) return;

                this.map = window.L.map(el).setView([65.0124, 25.4651], 12);
                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19,
                }).addTo(this.map);

                this.routeLayer = window.L.layerGroup().addTo(this.map);
                this.markerLayer = window.L.layerGroup().addTo(this.map);

                this.map.on('click', (event) => {
                    if (!this.pinMode) return;
                    const { lat, lng } = event.latlng;
                    const label = `Custom Oulu Stop #${this.customCounter++}`;
                    this.stops.push({
                        uid: `custom-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
                        id: `custom-${Date.now()}`,
                        name: label,
                        address: `Oulu Pin (${lat.toFixed(4)}, ${lng.toFixed(4)})`,
                        category: 'Custom',
                        lat: Number(lat.toFixed(5)),
                        lng: Number(lng.toFixed(5)),
                        stay_minutes: 30,
                    });
                    this.activePresetId = null;
                    this.pinMode = false;
                    this.renderJourneyMap();
                    notifyToast(`${label} pinned to your itinerary.`);
                });

                this.renderJourneyMap();
                this.fitJourneyBounds();
            };

            this.$nextTick(bootMap);
        },

        get categories() {
            const unique = [...new Set(this.attractions.map((a) => a.category))];
            return ['All', ...unique];
        },

        get filteredAttractions() {
            if (this.selectedCategory === 'All') return this.attractions;
            return this.attractions.filter((a) => a.category === this.selectedCategory);
        },

        get selectedVehicle() {
            return this.vehicleTypes.find((v) => Number(v.id) === Number(this.vehicleTypeId)) || this.vehicleTypes[0] || {
                name: 'Standard Taxi',
                base_fare: 6.5,
                per_km_rate: 1.85,
                per_minute_rate: 0.35,
            };
        },

        get itineraryComputation() {
            const legs = [];
            const scheduled = [];
            let clock = parseMinutes(this.startTime);

            this.stops.forEach((stop, index) => {
                if (index === 0) {
                    scheduled.push({
                        ...stop,
                        timeWindowLabel: `Departs ${formatClock(clock)}`,
                    });
                    return;
                }

                const prev = this.stops[index - 1];
                const dist = roadDistanceKm(prev, stop);
                const driveMin = Math.max(5, Math.ceil((dist / 36) * 60));
                const departTime = formatClock(clock);
                clock += driveMin;
                const arriveTime = formatClock(clock);

                legs.push({
                    id: `leg-${index}`,
                    from: prev,
                    to: stop,
                    distanceKm: dist,
                    driveMin,
                    departTime,
                    arriveTime,
                    riskScore: estimateLegRisk(prev, stop, dist),
                });

                const isLastStop = index === this.stops.length - 1 && !this.roundTrip;
                const stay = isLastStop ? 0 : Number(stop.stay_minutes || 0);
                const departAfterStay = formatClock(clock + stay);

                scheduled.push({
                    ...stop,
                    timeWindowLabel: stay > 0 ? `${arriveTime} – ${departAfterStay}` : `Arrives ${arriveTime}`,
                });

                clock += stay;
            });

            if (this.roundTrip && this.stops.length >= 2) {
                const last = this.stops[this.stops.length - 1];
                const first = this.stops[0];
                const dist = roadDistanceKm(last, first);
                const driveMin = Math.max(5, Math.ceil((dist / 36) * 60));
                const departTime = formatClock(clock);
                clock += driveMin;
                const arriveTime = formatClock(clock);

                legs.push({
                    id: 'leg-return',
                    from: last,
                    to: first,
                    distanceKm: dist,
                    driveMin,
                    departTime,
                    arriveTime,
                    riskScore: estimateLegRisk(last, first, dist),
                });
            }

            return { legs, scheduled, endClock: formatClock(clock) };
        },

        get legs() {
            return this.itineraryComputation.legs;
        },

        get scheduledStops() {
            return this.itineraryComputation.scheduled;
        },

        get finalArrivalTime() {
            return this.itineraryComputation.endClock;
        },

        get totalDistanceKm() {
            return Number(this.legs.reduce((sum, l) => sum + l.distanceKm, 0).toFixed(1));
        },

        get totalDriveMinutes() {
            return this.legs.reduce((sum, l) => sum + l.driveMin, 0);
        },

        get totalStayMinutes() {
            return this.stops.reduce((sum, s, idx) => {
                if (idx === 0) return sum;
                if (idx === this.stops.length - 1 && !this.roundTrip) return sum;
                return sum + Number(s.stay_minutes || 0);
            }, 0);
        },

        get totalJourneyMinutes() {
            return this.totalDriveMinutes + this.totalStayMinutes;
        },

        get averageRiskScore() {
            if (!this.legs.length) return 0;
            const total = this.legs.reduce((sum, l) => sum + l.riskScore, 0);
            return Math.round(total / this.legs.length);
        },

        get fareBreakdown() {
            if (!this.legs.length) {
                return { base: 0, distance: 0, driving: 0, waiting: 0, total: 0 };
            }
            const v = this.selectedVehicle;
            const base = Number(v.base_fare || 6.5);
            const distance = Number((this.totalDistanceKm * Number(v.per_km_rate || 1.85)).toFixed(2));
            const driving = Number((this.totalDriveMinutes * Number(v.per_minute_rate || 0.35)).toFixed(2));
            const waiting = Number((this.totalStayMinutes * Number(v.per_minute_rate || 0.35) * 0.5).toFixed(2));
            const total = Number((base + distance + driving + waiting).toFixed(2));
            return { base, distance, driving, waiting, total };
        },

        get bookingHandoffUrl() {
            if (this.stops.length < 2) return this.bookingBaseUrl;
            const first = this.stops[0];
            const finalStop = this.roundTrip ? first : this.stops[this.stops.length - 1];
            const stopNames = this.stops.map((s, i) => `${i + 1}. ${s.name}${i > 0 && s.stay_minutes ? ` (${s.stay_minutes}m)` : ''}`).join(' -> ');

            const params = new URLSearchParams({
                pickup_address: first.address,
                destination_address: finalStop.address,
                booking_time: this.startTime,
                passengers: String(this.passengers),
                itinerary: stopNames,
            });
            return `${this.bookingBaseUrl}?${params.toString()}`;
        },

        hasStop(poiId) {
            return this.stops.some((s) => s.id === poiId);
        },

        ensureVehicleCapacity() {
            const current = this.selectedVehicle;
            if (current && current.passenger_capacity < this.passengers) {
                const fit = this.vehicleTypes.find((vt) => vt.passenger_capacity >= this.passengers);
                if (fit) this.vehicleTypeId = fit.id;
            }
        },

        applyPresetTour(tour, silent = false) {
            this.activePresetId = tour.id;
            this.roundTrip = Boolean(tour.round_trip);
            this.stops = tour.stop_ids
                .map((id) => this.attractions.find((a) => a.id === id))
                .filter(Boolean)
                .map((poi, idx) => ({
                    ...poi,
                    uid: `${poi.id}-${idx}-${Date.now()}`,
                    stay_minutes: idx === 0 ? 0 : (poi.default_stay ?? 30),
                }));

            this.renderJourneyMap();
            this.fitJourneyBounds();
            if (!silent) {
                notifyToast(`Loaded "${tour.name}" (${this.stops.length} stops).`);
            }
        },

        addStop(poi) {
            this.activePresetId = null;
            this.stops.push({
                ...poi,
                uid: `${poi.id}-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
                stay_minutes: this.stops.length === 0 ? 0 : (poi.default_stay ?? 30),
            });
            this.renderJourneyMap();
            this.fitJourneyBounds();
            notifyToast(`Added ${poi.name} to your itinerary.`);
        },

        removeStop(index) {
            const removed = this.stops[index];
            this.stops.splice(index, 1);
            this.activePresetId = null;
            this.renderJourneyMap();
            if (removed) notifyToast(`Removed ${removed.name}.`);
        },

        moveStop(index, direction) {
            const target = index + direction;
            if (target < 0 || target >= this.stops.length) return;
            const [item] = this.stops.splice(index, 1);
            this.stops.splice(target, 0, item);
            this.activePresetId = null;
            this.renderJourneyMap();
        },

        updateStay(index, minutes) {
            if (!this.stops[index]) return;
            this.stops[index].stay_minutes = minutes;
        },

        clearStops() {
            this.stops = [];
            this.activePresetId = null;
            this.renderJourneyMap();
        },

        optimizeOrder() {
            if (this.stops.length < 3) return;
            const beforeKm = this.totalDistanceKm;
            const start = this.stops[0];
            const remaining = this.stops.slice(1);
            const ordered = [start];

            while (remaining.length > 0) {
                const current = ordered[ordered.length - 1];
                let bestIdx = 0;
                let bestDist = Infinity;
                remaining.forEach((candidate, idx) => {
                    const d = roadDistanceKm(current, candidate);
                    if (d < bestDist) {
                        bestDist = d;
                        bestIdx = idx;
                    }
                });
                ordered.push(remaining.splice(bestIdx, 1)[0]);
            }

            this.stops = ordered;
            this.activePresetId = null;
            this.renderJourneyMap();
            this.fitJourneyBounds();

            const saved = Number((beforeKm - this.totalDistanceKm).toFixed(1));
            notifyToast(saved > 0.1 ? `Stop order optimized — saved ${saved} km.` : 'Your stops are already in optimal driving order.');
        },

        async copyItinerary() {
            if (!this.legs.length) return;
            const lines = [
                `Arctic Hero Oulu Multi-Stop Itinerary (${this.passengers} pax · ${this.selectedVehicle?.name})`,
                ...this.scheduledStops.map((s, i) => `${i + 1}. ${s.name} — ${s.timeWindowLabel}`),
                ...(this.roundTrip ? [`Return to ${this.stops[0].name} — Arrives ${this.finalArrivalTime}`] : []),
                `Total: ${formatDistance(this.totalDistanceKm)} · ${formatDuration(this.totalJourneyMinutes)} · Est. ${formatCurrency(this.fareBreakdown.total)}`,
            ].join('\n');

            try {
                await navigator.clipboard.writeText(lines);
                notifyToast('Itinerary summary copied to clipboard.');
            } catch {
                notifyToast('Ready to book — itinerary attached to booking link.');
            }
        },

        renderJourneyMap() {
            if (!this.map || !window.L || !this.routeLayer || !this.markerLayer) return;

            this.routeLayer.clearLayers();
            this.markerLayer.clearLayers();

            // Draw leg polylines colored by indicative risk
            this.legs.forEach((leg, idx) => {
                const color = getRiskTier(leg.riskScore).color;
                window.L.polyline(
                    [
                        [leg.from.lat, leg.from.lng],
                        [leg.to.lat, leg.to.lng],
                    ],
                    { color: '#11110f', weight: 7, opacity: 0.65 }
                ).addTo(this.routeLayer);

                const line = window.L.polyline(
                    [
                        [leg.from.lat, leg.from.lng],
                        [leg.to.lat, leg.to.lng],
                    ],
                    {
                        color,
                        weight: 4,
                        opacity: 1,
                        dashArray: leg.id === 'leg-return' ? '8 6' : null,
                    }
                ).addTo(this.routeLayer);

                line.bindPopup(
                    `<strong>Leg ${idx + 1}: ${leg.from.name} → ${leg.to.name}</strong><br>${formatDistance(leg.distanceKm)} · ${leg.driveMin} min<br>Est. risk: <b>${leg.riskScore}/100</b>`
                );
            });

            // Numbered stop markers
            this.stops.forEach((stop, index) => {
                const icon = window.L.divIcon({
                    className: 'ah-custom-pin',
                    html: `<div style="width:26px;height:26px;background:#11110f;color:#f5df00;border:2px solid #ffffff;display:grid;place-items:center;font-weight:700;font-size:12px;font-family:monospace;box-shadow:0 2px 6px rgba(0,0,0,0.35);">${index + 1}</div>`,
                    iconSize: [26, 26],
                    iconAnchor: [13, 13],
                });

                window.L.marker([stop.lat, stop.lng], { icon })
                    .bindPopup(`<strong>Stop ${index + 1}: ${stop.name}</strong><br>${stop.address}`)
                    .addTo(this.markerLayer);
            });
        },

        fitJourneyBounds() {
            if (!this.map || !window.L || this.stops.length === 0) return;
            const coords = this.stops.map((s) => [s.lat, s.lng]);
            if (coords.length === 1) {
                this.map.setView(coords[0], 13, { animate: true });
            } else {
                this.map.fitBounds(window.L.latLngBounds(coords), { padding: [45, 45], maxZoom: 14, animate: true });
            }
        },
    }));
}
