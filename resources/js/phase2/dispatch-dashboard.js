/**
 * Arctic Hero Phase 2 — Task 4: Booking Calendar & Dispatch Dashboard Controller
 */

import { fetchPhase2Endpoint, formatCurrency, getRiskTier, notifyToast } from './api-client';

const DISPATCH_BADGE_MAP = {
    unassigned: 'ah-badge-warning',
    dispatched: 'ah-badge-info',
    en_route: 'ah-badge-success',
    completed: 'ah-badge-neutral',
    cancelled: 'ah-badge-danger',
};

function formatLabel(value) {
    return String(value || '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}

function toMinutes(timeStr) {
    const [hours = 0, mins = 0] = String(timeStr || '00:00').split(':').map(Number);
    return hours * 60 + mins;
}

function parseIsoDate(iso) {
    const [y, m, d] = String(iso).split('-').map(Number);
    return new Date(y, (m || 1) - 1, d || 1);
}

function toIsoDate(date) {
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

export function registerDispatchComponents(Alpine) {
    Alpine.data('ahDispatchDashboard', (initialDate, initialBookings = [], initialDrivers = []) => ({
        todayIso: initialDate,
        selectedDate: initialDate,
        viewMode: 'day',
        searchQuery: '',
        bookings: initialBookings,
        drivers: initialDrivers,

        activeBookingId: null,
        dispatchForm: {
            driver_id: '',
            dispatch_status: 'dispatched',
            notes: '',
        },

        formatLabel,
        formatCurrency,
        dispatchBadgeClass: (status) => DISPATCH_BADGE_MAP[status] || 'ah-badge-neutral',
        riskBadgeClass: (score) => getRiskTier(score).badgeClass,

        get filteredBookings() {
            const needle = this.searchQuery.trim().toLowerCase();
            if (!needle) return this.bookings;
            return this.bookings.filter((b) =>
                [b.booking_code, b.customer_name, b.pickup_address, b.destination_address, b.driver_name, b.vehicle_type]
                    .filter(Boolean)
                    .some((field) => String(field).toLowerCase().includes(needle))
            );
        },

        get selectedDayBookings() {
            return this.filteredBookings
                .filter((b) => b.booking_date === this.selectedDate)
                .sort((a, b) => a.booking_time.localeCompare(b.booking_time));
        },

        get selectedDayRevenue() {
            return this.selectedDayBookings
                .filter((b) => b.dispatch_status !== 'cancelled')
                .reduce((sum, b) => sum + Number(b.total_fare || 0), 0);
        },

        get unassignedBookings() {
            return this.filteredBookings
                .filter((b) => b.dispatch_status === 'unassigned')
                .sort((a, b) => `${a.booking_date} ${a.booking_time}`.localeCompare(`${b.booking_date} ${b.booking_time}`));
        },

        get activeDispatchedCount() {
            return this.bookings.filter((b) => b.dispatch_status === 'dispatched' || b.dispatch_status === 'en_route').length;
        },

        get eligibleDrivers() {
            return this.drivers.filter((d) => d.compliance !== 'expired');
        },

        get selectedDateLabel() {
            return parseIsoDate(this.selectedDate).toLocaleDateString('en-GB', { month: 'short', day: 'numeric' });
        },

        get selectedDateLong() {
            return parseIsoDate(this.selectedDate).toLocaleDateString('en-GB', {
                weekday: 'long',
                day: 'numeric',
                month: 'long',
                year: 'numeric',
            });
        },

        get weekDays() {
            const anchor = parseIsoDate(this.selectedDate);
            const dayOfWeek = anchor.getDay();
            const diffToMonday = dayOfWeek === 0 ? -6 : 1 - dayOfWeek;
            const monday = new Date(anchor);
            monday.setDate(anchor.getDate() + diffToMonday);

            return Array.from({ length: 7 }, (_, offset) => {
                const current = new Date(monday);
                current.setDate(monday.getDate() + offset);
                const iso = toIsoDate(current);
                const items = this.filteredBookings
                    .filter((b) => b.booking_date === iso)
                    .sort((a, b) => a.booking_time.localeCompare(b.booking_time));

                return {
                    iso,
                    isSelected: iso === this.selectedDate,
                    weekday: current.toLocaleDateString('en-GB', { weekday: 'short' }),
                    shortLabel: current.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }),
                    items,
                };
            });
        },

        get boardColumns() {
            const definitions = [
                { key: 'unassigned', label: 'Unassigned' },
                { key: 'dispatched', label: 'Dispatched' },
                { key: 'en_route', label: 'En route' },
                { key: 'completed', label: 'Completed' },
            ];
            return definitions.map((col) => ({
                ...col,
                items: this.filteredBookings
                    .filter((b) => b.dispatch_status === col.key)
                    .sort((a, b) => `${a.booking_date} ${a.booking_time}`.localeCompare(`${b.booking_date} ${b.booking_time}`)),
            }));
        },

        get activeBooking() {
            return this.bookings.find((b) => Number(b.id) === Number(this.activeBookingId)) || null;
        },

        get selectedDriverObj() {
            if (!this.dispatchForm.driver_id) return null;
            return this.drivers.find((d) => Number(d.id) === Number(this.dispatchForm.driver_id)) || null;
        },

        get dispatchDriverBlocked() {
            return this.selectedDriverObj ? this.selectedDriverObj.compliance === 'expired' : false;
        },

        get dispatchCapacityWarning() {
            if (!this.activeBooking || !this.selectedDriverObj) return false;
            return Number(this.activeBooking.passengers) > Number(this.selectedDriverObj.passenger_capacity);
        },

        get dispatchTimeConflict() {
            if (!this.activeBooking || !this.selectedDriverObj) return null;
            const targetMins = toMinutes(this.activeBooking.booking_time);
            return (
                this.bookings.find(
                    (b) =>
                        Number(b.id) !== Number(this.activeBooking.id) &&
                        Number(b.driver_id) === Number(this.selectedDriverObj.id) &&
                        b.booking_date === this.activeBooking.booking_date &&
                        b.dispatch_status !== 'cancelled' &&
                        Math.abs(toMinutes(b.booking_time) - targetMins) < 45
                ) || null
            );
        },

        driverTripCount(driverId) {
            return this.bookings.filter(
                (b) =>
                    Number(b.driver_id) === Number(driverId) &&
                    b.dispatch_status !== 'cancelled' &&
                    b.dispatch_status !== 'completed'
            ).length;
        },

        shiftDate(days) {
            const next = parseIsoDate(this.selectedDate);
            next.setDate(next.getDate() + days);
            this.selectedDate = toIsoDate(next);
        },

        goToday() {
            this.selectedDate = this.todayIso;
        },

        openDispatchDrawer(bookingId) {
            const match = this.bookings.find((b) => Number(b.id) === Number(bookingId));
            if (!match) return;
            this.activeBookingId = match.id;
            this.dispatchForm.driver_id = match.driver_id || '';
            this.dispatchForm.dispatch_status = match.dispatch_status === 'unassigned' ? 'dispatched' : match.dispatch_status;
            this.dispatchForm.notes = match.notes || '';

            window.ArcticHeroUI.openDrawer('dispatch-assign', {
                title: `Dispatch · ${match.booking_code}`,
            });
        },

        async confirmDispatch() {
            if (!this.activeBooking || this.dispatchDriverBlocked) return;

            const driver = this.selectedDriverObj;
            const nextStatus = driver ? this.dispatchForm.dispatch_status : 'unassigned';

            await fetchPhase2Endpoint(
                `/admin/api/dispatch/${this.activeBooking.id}`,
                {
                    method: 'PATCH',
                    body: JSON.stringify({
                        driver_id: driver ? driver.id : null,
                        dispatch_status: nextStatus,
                        notes: this.dispatchForm.notes,
                    }),
                },
                { updated: true }
            );

            this.activeBooking.driver_id = driver ? driver.id : null;
            this.activeBooking.driver_name = driver ? driver.name : null;
            this.activeBooking.vehicle_name = driver ? driver.vehicle_name : null;
            this.activeBooking.dispatch_status = nextStatus;
            this.activeBooking.notes = this.dispatchForm.notes;

            window.ArcticHeroUI.closeDrawer('dispatch-assign');
            notifyToast(
                driver
                    ? `${this.activeBooking.booking_code} dispatched to ${driver.name} (${formatLabel(nextStatus)}).`
                    : `${this.activeBooking.booking_code} returned to unassigned queue.`
            );
        },

        async advanceStatus(bookingId, nextStatus) {
            const booking = this.bookings.find((b) => Number(b.id) === Number(bookingId));
            if (!booking) return;

            await fetchPhase2Endpoint(
                `/admin/api/dispatch/${booking.id}`,
                { method: 'PATCH', body: JSON.stringify({ dispatch_status: nextStatus }) },
                { updated: true }
            );

            booking.dispatch_status = nextStatus;
            notifyToast(`${booking.booking_code} updated to ${formatLabel(nextStatus)}.`);
        },
    }));
}
