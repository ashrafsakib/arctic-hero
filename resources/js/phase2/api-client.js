/**
 * Arctic Hero Phase 2 — API Client & Formatting Utilities
 *
 * Supports live Laravel JSON endpoints with automatic fallback to agreed
 * sample API payloads during Period 1 parallel frontend development.
 */

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

export const RISK_TIERS = {
    low: {
        key: 'low',
        label: 'Low risk',
        color: '#16a34a',
        badgeClass: 'ah-badge-risk-low',
        fillClass: 'tier-low',
    },
    moderate: {
        key: 'moderate',
        label: 'Moderate risk',
        color: '#d97706',
        badgeClass: 'ah-badge-risk-moderate',
        fillClass: 'tier-moderate',
    },
    elevated: {
        key: 'elevated',
        label: 'Elevated risk',
        color: '#ea580c',
        badgeClass: 'ah-badge-risk-elevated',
        fillClass: 'tier-elevated',
    },
    high: {
        key: 'high',
        label: 'High risk',
        color: '#dc2626',
        badgeClass: 'ah-badge-risk-high',
        fillClass: 'tier-high',
    },
};

export function getRiskTier(score) {
    const numeric = Math.max(0, Math.min(100, Math.round(Number(score) || 0)));
    if (numeric < 25) return RISK_TIERS.low;
    if (numeric < 50) return RISK_TIERS.moderate;
    if (numeric < 75) return RISK_TIERS.elevated;
    return RISK_TIERS.high;
}

export function formatCurrency(amount) {
    return `€${Number(amount || 0).toFixed(2)}`;
}

export function formatDistance(km) {
    return `${Number(km || 0).toFixed(1)} km`;
}

export function formatDuration(minutes) {
    const mins = Math.max(1, Math.round(Number(minutes) || 0));
    if (mins < 60) return `${mins} min`;
    const hours = Math.floor(mins / 60);
    const remainder = mins % 60;
    return remainder ? `${hours} h ${remainder} min` : `${hours} h`;
}

export function notifyToast(message, tone = 'info') {
    window.dispatchEvent(new CustomEvent('ah-toast', { detail: { message, tone } }));
}

export async function fetchPhase2Endpoint(url, options = {}, sampleFallback = null) {
    const method = (options.method || 'GET').toUpperCase();
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(method !== 'GET' ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() } : {}),
        ...(options.headers || {}),
    };

    try {
        const response = await fetch(url, { ...options, method, headers });
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }
        const payload = await response.json();
        return { ok: true, source: 'api', data: payload };
    } catch (error) {
        if (typeof sampleFallback === 'function') {
            return { ok: true, source: 'sample', data: sampleFallback(), error: error.message };
        }
        if (sampleFallback !== null) {
            return { ok: true, source: 'sample', data: sampleFallback, error: error.message };
        }
        return { ok: false, source: 'error', data: null, error: error.message };
    }
}
