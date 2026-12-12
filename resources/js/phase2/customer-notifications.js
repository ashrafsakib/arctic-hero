/**
 * Arctic Hero Phase 2 — Task 9: Customer Notification Center, Bell & Booking UX Enhancements
 */

import { fetchPhase2Endpoint, notifyToast } from './api-client';
import { SAMPLE_NOTIFICATIONS } from './sample-data';

const CATEGORY_MAP = {
    dispatch: { label: 'Dispatch & driver', badge: 'ah-badge-info' },
    safety: { label: 'Winter safety', badge: 'ah-badge-risk-moderate' },
    reminder: { label: 'Booking reminder', badge: 'ah-badge-success' },
};

function bindBookingQuickPlaces() {
    const form = document.querySelector('[data-booking-form]');
    if (!form) return;

    const pickupBtn = form.querySelector('[data-select-pickup]');
    const destBtn = form.querySelector('[data-select-destination]');
    const pickupInput = form.elements.pickup_address;
    const destInput = form.elements.destination_address;

    let activeField = 'pickup';
    pickupBtn?.addEventListener('click', () => {
        activeField = 'pickup';
    });
    destBtn?.addEventListener('click', () => {
        activeField = 'destination';
    });
    pickupInput?.addEventListener('focus', () => {
        activeField = 'pickup';
    });
    destInput?.addEventListener('focus', () => {
        activeField = 'destination';
    });

    form.querySelectorAll('[data-quick-place]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const targetInput = activeField === 'destination' ? destInput : pickupInput;
            if (!targetInput) return;
            targetInput.value = chip.dataset.quickPlace || '';
            targetInput.dispatchEvent(new Event('change', { bubbles: true }));
            // Automatically advance focus to destination after filling pickup
            if (activeField === 'pickup' && destBtn) {
                activeField = 'destination';
                destBtn.click();
            }
        });
    });
}

export function registerNotificationComponents(Alpine) {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bindBookingQuickPlaces);
    } else {
        bindBookingQuickPlaces();
    }

    Alpine.data('ahNotificationBell', (centerUrl = '/my/notifications') => ({
        open: false,
        centerUrl,
        items: SAMPLE_NOTIFICATIONS.map((item) => ({ ...item })),

        get unreadCount() {
            return this.items.filter((item) => !item.read).length;
        },

        async markAllRead() {
            await fetchPhase2Endpoint(
                '/api/notifications/read-all',
                { method: 'POST' },
                { updated: true }
            );
            this.items.forEach((item) => {
                item.read = true;
            });
            notifyToast('All ride notifications marked as read.');
        },
    }));

    Alpine.data('ahNotificationCenter', (initialNotifications = [], initialPreferences = {}) => ({
        notifications: initialNotifications,
        preferences: { ...initialPreferences },
        activeFilter: 'all',

        filterTabs: [
            { key: 'all', label: 'All' },
            { key: 'unread', label: 'Unread' },
            { key: 'dispatch', label: 'Dispatch' },
            { key: 'safety', label: 'Safety' },
            { key: 'reminder', label: 'Reminders' },
        ],

        get unreadCount() {
            return this.notifications.filter((n) => !n.read).length;
        },

        get filteredNotifications() {
            if (this.activeFilter === 'all') return this.notifications;
            if (this.activeFilter === 'unread') return this.notifications.filter((n) => !n.read);
            return this.notifications.filter((n) => n.category === this.activeFilter);
        },

        categoryLabel(cat) {
            return CATEGORY_MAP[cat]?.label || 'Update';
        },

        categoryBadgeClass(cat) {
            return CATEGORY_MAP[cat]?.badge || 'ah-badge-neutral';
        },

        async toggleRead(id) {
            const match = this.notifications.find((n) => String(n.id) === String(id));
            if (!match) return;
            const nextRead = !match.read;

            await fetchPhase2Endpoint(
                `/api/notifications/${id}/read`,
                { method: 'PATCH', body: JSON.stringify({ read: nextRead }) },
                { id, read: nextRead }
            );

            match.read = nextRead;
            notifyToast(nextRead ? 'Notification marked as read.' : 'Notification marked as unread.');
        },

        async markAllRead() {
            await fetchPhase2Endpoint(
                '/api/notifications/read-all',
                { method: 'POST' },
                { updated: true }
            );
            this.notifications.forEach((n) => {
                n.read = true;
            });
            notifyToast('All notifications marked as read.');
        },

        async dismiss(id) {
            await fetchPhase2Endpoint(
                `/api/notifications/${id}`,
                { method: 'DELETE' },
                { deleted: true }
            );
            this.notifications = this.notifications.filter((n) => String(n.id) !== String(id));
            notifyToast('Notification dismissed.');
        },

        async savePreferences() {
            await fetchPhase2Endpoint(
                '/api/notifications/preferences',
                { method: 'PATCH', body: JSON.stringify(this.preferences) },
                this.preferences
            );
            notifyToast('Booking reminder & safety alert preferences saved.');
        },
    }));
}
