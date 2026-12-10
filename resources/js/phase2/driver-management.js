/**
 * Arctic Hero Phase 2 — Task 2: Driver Management UI Controllers
 */

import { fetchPhase2Endpoint, notifyToast } from './api-client';

const BADGE_CLASS_MAP = {
    on_duty: 'ah-badge-success',
    available: 'ah-badge-success',
    verified: 'ah-badge-success',
    off_duty: 'ah-badge-neutral',
    pending: 'ah-badge-warning',
    expiring_soon: 'ah-badge-warning',
    inactive: 'ah-badge-danger',
    expired: 'ah-badge-danger',
};

function formatLabel(value) {
    return String(value || '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}

function statusBadgeClass(status) {
    return BADGE_CLASS_MAP[status] || 'ah-badge-neutral';
}

export function registerDriverComponents(Alpine) {
    Alpine.data('ahDriverDirectory', (initialDrivers = []) => ({
        drivers: initialDrivers,
        selected: null,

        formatLabel,
        statusBadgeClass,

        inspectDriver(driverId) {
            const match = this.drivers.find((driver) => Number(driver.id) === Number(driverId));
            if (!match) return;
            this.selected = match;
            window.ArcticHeroUI.openDrawer('driver-inspect', {
                title: match.name,
                payload: match,
            });
        },

        async updateDriverStatus(driverId, nextStatus) {
            const match = this.drivers.find((driver) => Number(driver.id) === Number(driverId));
            if (!match) return;

            await fetchPhase2Endpoint(
                `/admin/api/drivers/${driverId}/status`,
                { method: 'PATCH', body: JSON.stringify({ status: nextStatus }) },
                { id: driverId, status: nextStatus }
            );

            match.status = nextStatus;
            notifyToast(`${match.name} shift status set to ${formatLabel(nextStatus)}.`);
        },

        async markDocumentVerified(driverId, docId) {
            const match = this.drivers.find((driver) => Number(driver.id) === Number(driverId));
            if (!match) return;
            const doc = (match.documents || []).find((item) => Number(item.id) === Number(docId));
            if (!doc) return;

            await fetchPhase2Endpoint(
                `/admin/api/drivers/${driverId}/documents/${docId}`,
                { method: 'PATCH', body: JSON.stringify({ status: 'verified' }) },
                { id: docId, status: 'verified' }
            );

            doc.status = 'verified';
            notifyToast(`${doc.type} marked as verified.`);
        },
    }));

    Alpine.data('ahDriverProfile', (initialDriver) => ({
        driver: initialDriver,
        documents: [...(initialDriver.documents || [])],
        newDoc: {
            type: 'Taxi Driver Permit',
            number: '',
            issued_at: new Date().toISOString().slice(0, 10),
            expires_at: new Date(Date.now() + 365 * 24 * 60 * 60 * 1000).toISOString().slice(0, 10),
            status: 'verified',
            file_name: 'document-upload.pdf',
        },

        formatLabel,
        statusBadgeClass,

        get computedCompliance() {
            if (this.documents.some((doc) => doc.status === 'expired')) return 'expired';
            if (this.documents.some((doc) => doc.status === 'expiring_soon' || doc.status === 'pending')) {
                return 'expiring_soon';
            }
            return 'verified';
        },

        async onShiftStatusChange() {
            await fetchPhase2Endpoint(
                `/admin/api/drivers/${this.driver.id}/status`,
                { method: 'PATCH', body: JSON.stringify({ status: this.driver.status }) },
                { id: this.driver.id, status: this.driver.status }
            );

            notifyToast(`Shift availability updated to ${formatLabel(this.driver.status)}.`);
        },

        async setDocumentStatus(docId, nextStatus) {
            const doc = this.documents.find((item) => Number(item.id) === Number(docId));
            if (!doc) return;

            await fetchPhase2Endpoint(
                `/admin/api/drivers/${this.driver.id}/documents/${docId}`,
                { method: 'PATCH', body: JSON.stringify({ status: nextStatus }) },
                { id: docId, status: nextStatus }
            );

            doc.status = nextStatus;
            notifyToast(`${doc.type} status updated to ${formatLabel(nextStatus)}.`);
        },

        async addDocument() {
            if (!this.newDoc.number.trim()) return;

            const record = {
                id: Date.now(),
                type: this.newDoc.type,
                number: this.newDoc.number.trim().toUpperCase(),
                issued_at: this.newDoc.issued_at,
                expires_at: this.newDoc.expires_at,
                status: this.newDoc.status,
                file_name: this.newDoc.file_name || 'document-upload.pdf',
            };

            await fetchPhase2Endpoint(
                `/admin/api/drivers/${this.driver.id}/documents`,
                { method: 'POST', body: JSON.stringify(record) },
                record
            );

            this.documents.unshift(record);
            this.newDoc.number = '';
            window.ArcticHeroUI.closeDrawer('upload-driver-doc');
            notifyToast(`${record.type} (${record.number}) added to compliance vault.`);
        },

        async removeDocument(docId) {
            const doc = this.documents.find((item) => Number(item.id) === Number(docId));
            if (!doc) return;

            await fetchPhase2Endpoint(
                `/admin/api/drivers/${this.driver.id}/documents/${docId}`,
                { method: 'DELETE' },
                { deleted: true }
            );

            this.documents = this.documents.filter((item) => Number(item.id) !== Number(docId));
            notifyToast(`${doc.type} removed from compliance vault.`);
        },
    }));
}
