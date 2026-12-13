/**
 * Arctic Hero Phase 2 — Reusable Alpine.js Component Registrations
 */

import {
    fetchPhase2Endpoint,
    formatCurrency,
    formatDistance,
    formatDuration,
    getRiskTier,
    notifyToast,
} from './api-client';
import { registerDriverComponents } from './driver-management';
import { registerVehicleAssignmentComponents } from './vehicle-assignment';
import { registerDispatchComponents } from './dispatch-dashboard';
import { registerSafeRoutingComponents } from './safe-routing-map';
import { registerJourneyPlannerComponents } from './journey-planner';
import { registerAnalyticsComponents } from './analytics-dashboard';
import { registerNotificationComponents } from './customer-notifications';
import { registerTripTrackerComponents } from './trip-tracker';

export function registerPhase2Components(Alpine) {
    registerDriverComponents(Alpine);
    registerVehicleAssignmentComponents(Alpine);
    registerDispatchComponents(Alpine);
    registerSafeRoutingComponents(Alpine);
    registerJourneyPlannerComponents(Alpine);
    registerAnalyticsComponents(Alpine);
    registerNotificationComponents(Alpine);
    registerTripTrackerComponents(Alpine);
    Alpine.data('ahDrawer', (name) => ({
        name,
        open: false,
        dynamicTitle: '',
        payload: null,
        previouslyFocused: null,

        focusables() {
            const selector =
                'a[href], button:not([disabled]), input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
            return [...this.$el.querySelectorAll(selector)].filter(
                (el) => el.offsetParent !== null
            );
        },

        trapFocus(event) {
            if (!this.open || event.key !== 'Tab') return;
            const nodes = this.focusables();
            if (!nodes.length) return;
            const first = nodes[0];
            const last = nodes[nodes.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        handleOpen(detail) {
            const target = typeof detail === 'string' ? detail : detail?.name;
            if (target !== this.name) return;
            this.previouslyFocused = document.activeElement;
            this.dynamicTitle = typeof detail === 'object' && detail?.title ? detail.title : '';
            this.payload = typeof detail === 'object' ? (detail?.payload ?? null) : null;
            this.open = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => {
                const closeBtn = this.$el.querySelector('.ah-drawer-close');
                const first = closeBtn || this.focusables()[0];
                if (first) first.focus();
            });
        },

        handleClose(detail) {
            if (!detail || detail === this.name || detail?.name === this.name) {
                this.close();
            }
        },

        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
            if (this.previouslyFocused && typeof this.previouslyFocused.focus === 'function') {
                const target = this.previouslyFocused;
                this.previouslyFocused = null;
                this.$nextTick(() => target.focus());
            }
        },
    }));

    Alpine.data('ahTabs', (initialTab = '') => ({
        activeTab: initialTab,
        select(tabId) {
            this.activeTab = tabId;
            this.$dispatch('tab-changed', { tab: tabId });
        },
        isActive(tabId) {
            return this.activeTab === tabId;
        },
        handleTabKeydown(event) {
            const tabButtons = [...this.$el.querySelectorAll('[role="tab"]')];
            if (!tabButtons.length) return;
            const currentIdx = tabButtons.indexOf(event.currentTarget);
            if (currentIdx === -1) return;

            let nextIdx = null;
            if (event.key === 'ArrowRight') nextIdx = (currentIdx + 1) % tabButtons.length;
            else if (event.key === 'ArrowLeft') nextIdx = (currentIdx - 1 + tabButtons.length) % tabButtons.length;
            else if (event.key === 'Home') nextIdx = 0;
            else if (event.key === 'End') nextIdx = tabButtons.length - 1;

            if (nextIdx !== null) {
                event.preventDefault();
                const targetBtn = tabButtons[nextIdx];
                const tabId = targetBtn.dataset.tabId;
                if (tabId) this.select(tabId);
                targetBtn.focus();
            }
        },
    }));

    Alpine.data('ahToastStack', () => ({
        toasts: [],
        push(detail) {
            const id = `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;
            const message = typeof detail === 'string' ? detail : detail?.message;
            if (!message) return;
            const tone = typeof detail === 'object' && detail?.tone ? detail.tone : 'info';
            this.toasts.push({ id, message, tone });
            setTimeout(() => this.dismiss(id), 4500);
        },
        dismiss(id) {
            this.toasts = this.toasts.filter((toast) => toast.id !== id);
        },
    }));

    window.ArcticHeroUI = {
        fetchPhase2Endpoint,
        getRiskTier,
        formatCurrency,
        formatDistance,
        formatDuration,
        notifyToast,
        openDrawer(name, options = {}) {
            window.dispatchEvent(new CustomEvent('open-drawer', { detail: { name, ...options } }));
        },
        closeDrawer(name) {
            window.dispatchEvent(new CustomEvent('close-drawer', { detail: name }));
        },
    };
}
