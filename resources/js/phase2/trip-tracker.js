/**
 * Arctic Hero — Live Trip Tracking & Auto-Polling Map Controller
 */

import { notifyToast } from './api-client';

export function registerTripTrackerComponents(Alpine) {
    Alpine.data('ahLiveTripTracker', (initialTrip, pollUrl, shareUrl) => ({
        trip: initialTrip,
        pollUrl,
        shareUrl,
        refreshing: false,
        timer: null,
        map: null,

        steps: [
            { key: 'confirmed', label: 'Confirmed' },
            { key: 'dispatched', label: 'Driver assigned' },
            { key: 'en_route', label: 'En route' },
            { key: 'arrived', label: 'At pickup' },
            { key: 'completed', label: 'Completed' },
        ],

        init() {
            const bootMap = () => {
                if (!window.L) {
                    setTimeout(bootMap, 120);
                    return;
                }
                const el = document.getElementById('live-trip-map');
                if (!el || this.map) return;

                const start = [this.trip.pickup_lat, this.trip.pickup_lng];
                const end = [this.trip.destination_lat, this.trip.destination_lng];

                this.map = window.L.map(el).setView(start, 12);
                window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19,
                }).addTo(this.map);

                window.L.polyline([start, end], { color: '#11110f', weight: 6, opacity: 0.7 }).addTo(this.map);
                const route = window.L.polyline([start, end], { color: '#f5df00', weight: 3.5, dashArray: '8 6' }).addTo(this.map);

                window.L.circleMarker(start, {
                    radius: 8,
                    color: '#11110f',
                    weight: 3,
                    fillColor: '#16a34a',
                    fillOpacity: 1,
                })
                    .bindPopup(`<strong>Pickup</strong><br>${this.trip.pickup_address}`)
                    .addTo(this.map);

                window.L.circleMarker(end, {
                    radius: 8,
                    color: '#ffffff',
                    weight: 3,
                    fillColor: '#dc2626',
                    fillOpacity: 1,
                })
                    .bindPopup(`<strong>Destination</strong><br>${this.trip.destination_address}`)
                    .addTo(this.map);

                this.map.fitBounds(route.getBounds(), { padding: [45, 45], maxZoom: 14 });
            };

            this.$nextTick(bootMap);

            if (!this.trip.cancelled && this.trip.stage !== 'completed') {
                this.timer = setInterval(() => this.refreshNow(true), 15000);
            }
        },

        destroy() {
            if (this.timer) clearInterval(this.timer);
        },

        async refreshNow(silent = false) {
            this.refreshing = true;
            try {
                const res = await fetch(this.pollUrl, { headers: { Accept: 'application/json' } });
                if (res.ok) {
                    const body = await res.json();
                    if (body?.data) {
                        this.trip = body.data;
                        if (!silent) notifyToast(`Status synced: ${this.trip.stage_label}`);
                        if (this.trip.cancelled || this.trip.stage === 'completed') {
                            if (this.timer) clearInterval(this.timer);
                        }
                    }
                }
            } catch {
                if (!silent) notifyToast('Could not reach dispatch server; retrying shortly.');
            } finally {
                this.refreshing = false;
            }
        },

        async copyShareLink() {
            try {
                await navigator.clipboard.writeText(this.shareUrl);
                notifyToast('Shareable live tracking link copied to clipboard.');
            } catch {
                notifyToast(`Tracking link: ${this.shareUrl}`);
            }
        },
    }));
}
