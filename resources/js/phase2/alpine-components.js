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
import * as sampleData from './sample-data';
import { registerDriverComponents } from './driver-management';
import { registerVehicleAssignmentComponents } from './vehicle-assignment';
import { registerDispatchComponents } from './dispatch-dashboard';
import { registerSafeRoutingComponents } from './safe-routing-map';
import { registerJourneyPlannerComponents } from './journey-planner';
import { registerAnalyticsComponents } from './analytics-dashboard';
import { registerNotificationComponents } from './customer-notifications';

export function registerPhase2Components(Alpine) {
    registerDriverComponents(Alpine);
    registerVehicleAssignmentComponents(Alpine);
    registerDispatchComponents(Alpine);
    registerSafeRoutingComponents(Alpine);
    registerJourneyPlannerComponents(Alpine);
    registerAnalyticsComponents(Alpine);
    registerNotificationComponents(Alpine);
    Alpine.data('ahDrawer', (name) => ({
        name,
        open: false,
        dynamicTitle: '',
        payload: null,
        handleOpen(detail) {
            const target = typeof detail === 'string' ? detail : detail?.name;
            if (target !== this.name) return;
            this.dynamicTitle = typeof detail === 'object' && detail?.title ? detail.title : '';
            this.payload = typeof detail === 'object' ? (detail?.payload ?? null) : null;
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        handleClose(detail) {
            if (!detail || detail === this.name || detail?.name === this.name) {
                this.close();
            }
        },
        close() {
            this.open = false;
            document.body.classList.remove('overflow-hidden');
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
        sampleData,
        openDrawer(name, options = {}) {
            window.dispatchEvent(new CustomEvent('open-drawer', { detail: { name, ...options } }));
        },
        closeDrawer(name) {
            window.dispatchEvent(new CustomEvent('close-drawer', { detail: name }));
        },
    };
}
