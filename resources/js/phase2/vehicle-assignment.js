/**
 * Arctic Hero Phase 2 — Task 3: Vehicle Assignment & Maintenance Workbench
 */

import { fetchPhase2Endpoint, notifyToast } from './api-client';

const STATUS_BADGE_MAP = {
    active: 'ah-badge-success',
    completed: 'ah-badge-success',
    maintenance: 'ah-badge-warning',
    scheduled: 'ah-badge-info',
    in_progress: 'ah-badge-warning',
    overdue: 'ah-badge-danger',
    inactive: 'ah-badge-neutral',
};

const PRIORITY_BADGE_MAP = {
    low: 'ah-badge-risk-low',
    moderate: 'ah-badge-risk-moderate',
    high: 'ah-badge-risk-high',
};

function formatLabel(value) {
    return String(value || '')
        .replace(/_/g, ' ')
        .replace(/\b\w/g, (char) => char.toUpperCase());
}

export function registerVehicleAssignmentComponents(Alpine) {
    Alpine.data('ahVehicleWorkbench', (initialFleet = [], initialDrivers = [], initialMaintenance = []) => ({
        fleet: initialFleet,
        drivers: initialDrivers,
        maintenanceLogs: initialMaintenance,

        assignmentSearch: '',
        assignmentFilter: 'all',
        maintenanceFilter: 'all',

        assignForm: {
            vehicle_id: initialFleet[0]?.id || '',
            driver_id: '',
            shift_window: 'Morning (06:00–14:00)',
            notes: '',
        },

        maintForm: {
            vehicle_id: initialFleet[0]?.id || '',
            service_type: '',
            priority: 'moderate',
            scheduled_date: new Date().toISOString().slice(0, 10),
            workshop: 'Oulu AutoHuolto Limingantulli',
            estimated_cost: 250,
            hold_immediately: false,
            notes: '',
        },

        formatLabel,
        statusBadgeClass: (status) => STATUS_BADGE_MAP[status] || 'ah-badge-neutral',
        priorityBadgeClass: (priority) => PRIORITY_BADGE_MAP[priority] || 'ah-badge-neutral',

        get activeCount() {
            return this.fleet.filter((v) => v.status === 'active').length;
        },

        get readinessPercent() {
            return this.fleet.length ? Math.round((this.activeCount / this.fleet.length) * 100) : 0;
        },

        get assignedCount() {
            return this.fleet.filter((v) => Boolean(v.driver_id)).length;
        },

        get unassignedActiveCount() {
            return this.fleet.filter((v) => !v.driver_id && v.status === 'active').length;
        },

        get openMaintenanceCount() {
            return this.maintenanceLogs.filter((m) => m.status !== 'completed').length;
        },

        get filteredFleet() {
            const needle = this.assignmentSearch.trim().toLowerCase();
            return this.fleet.filter((vehicle) => {
                if (this.assignmentFilter === 'assigned' && !vehicle.driver_id) return false;
                if (this.assignmentFilter === 'unassigned' && (vehicle.driver_id || vehicle.status !== 'active')) return false;
                if (this.assignmentFilter === 'maintenance' && vehicle.status !== 'maintenance') return false;

                if (!needle) return true;
                return [
                    vehicle.name,
                    vehicle.registration_number,
                    vehicle.driver_name,
                    vehicle.shift_window,
                    vehicle.vehicle_type,
                ]
                    .filter(Boolean)
                    .some((field) => String(field).toLowerCase().includes(needle));
            });
        },

        get filteredMaintenance() {
            if (this.maintenanceFilter === 'all') return this.maintenanceLogs;
            return this.maintenanceLogs.filter((log) => log.status === this.maintenanceFilter);
        },

        get selectedDriverBlocked() {
            const driver = this.drivers.find((d) => Number(d.id) === Number(this.assignForm.driver_id));
            return driver ? driver.compliance === 'expired' : false;
        },

        get driverConflictVehicle() {
            if (!this.assignForm.driver_id) return null;
            return this.fleet.find(
                (v) =>
                    Number(v.driver_id) === Number(this.assignForm.driver_id) &&
                    Number(v.id) !== Number(this.assignForm.vehicle_id)
            ) || null;
        },

        serviceKmLabel(vehicle) {
            const remaining = Number(vehicle.next_service_km) - Number(vehicle.odometer_km);
            if (remaining <= 0) return `Overdue by ${Math.abs(remaining).toLocaleString()} km`;
            return `${remaining.toLocaleString()} km remaining`;
        },

        openAssignDrawer(vehicleId) {
            const target = this.fleet.find((v) => Number(v.id) === Number(vehicleId)) || this.fleet.find((v) => v.status === 'active');
            if (!target) {
                notifyToast('No active vehicle available for assignment.');
                return;
            }
            this.assignForm.vehicle_id = target.id;
            this.assignForm.driver_id = target.driver_id || '';
            this.assignForm.shift_window = target.shift_window || 'Morning (06:00–14:00)';
            this.assignForm.notes = '';

            window.ArcticHeroUI.openDrawer('vehicle-assign', {
                title: `Assign driver · ${target.name}`,
            });
        },

        async saveAssignment() {
            if (this.selectedDriverBlocked || !this.assignForm.driver_id) return;

            const vehicle = this.fleet.find((v) => Number(v.id) === Number(this.assignForm.vehicle_id));
            const driver = this.drivers.find((d) => Number(d.id) === Number(this.assignForm.driver_id));
            if (!vehicle || !driver) return;

            await fetchPhase2Endpoint(
                `/admin/api/vehicles/${vehicle.id}/assignments`,
                { method: 'POST', body: JSON.stringify(this.assignForm) },
                { vehicle_id: vehicle.id, driver_id: driver.id }
            );

            // Clear previous pairing if driver moved from another vehicle
            this.fleet.forEach((item) => {
                if (Number(item.driver_id) === Number(driver.id) && Number(item.id) !== Number(vehicle.id)) {
                    item.driver_id = null;
                    item.driver_name = null;
                    item.driver_code = null;
                    item.shift_window = null;
                }
            });

            vehicle.driver_id = driver.id;
            vehicle.driver_name = driver.name;
            vehicle.driver_code = driver.code;
            vehicle.shift_window = this.assignForm.shift_window;

            window.ArcticHeroUI.closeDrawer('vehicle-assign');
            notifyToast(`${driver.name} assigned to ${vehicle.name} (${this.assignForm.shift_window}).`);
        },

        async unassignDriver(vehicleId) {
            const vehicle = this.fleet.find((v) => Number(v.id) === Number(vehicleId));
            if (!vehicle || !vehicle.driver_name) return;

            const previousDriver = vehicle.driver_name;
            await fetchPhase2Endpoint(
                `/admin/api/vehicles/${vehicle.id}/assignments`,
                { method: 'DELETE' },
                { unassigned: true }
            );

            vehicle.driver_id = null;
            vehicle.driver_name = null;
            vehicle.driver_code = null;
            vehicle.shift_window = null;

            notifyToast(`${previousDriver} unassigned from ${vehicle.name}.`);
        },

        openMaintenanceDrawer(vehicleId = null) {
            this.maintForm.vehicle_id = vehicleId || this.fleet[0]?.id || '';
            this.maintForm.service_type = '';
            this.maintForm.priority = 'moderate';
            this.maintForm.hold_immediately = false;
            this.maintForm.notes = '';

            window.ArcticHeroUI.openDrawer('vehicle-maintenance', {
                title: 'Schedule vehicle maintenance',
            });
        },

        async saveMaintenance() {
            const vehicle = this.fleet.find((v) => Number(v.id) === Number(this.maintForm.vehicle_id));
            if (!vehicle || !this.maintForm.service_type.trim()) return;

            const newRecord = {
                id: Date.now(),
                vehicle_id: vehicle.id,
                vehicle_name: vehicle.name,
                registration: vehicle.registration_number,
                service_type: this.maintForm.service_type.trim(),
                priority: this.maintForm.priority,
                scheduled_date: this.maintForm.scheduled_date,
                workshop: this.maintForm.workshop.trim(),
                estimated_cost: Number(this.maintForm.estimated_cost || 0),
                status: this.maintForm.hold_immediately ? 'in_progress' : 'scheduled',
                notes: this.maintForm.notes.trim() || 'Logged via fleet maintenance workbench.',
            };

            await fetchPhase2Endpoint(
                `/admin/api/vehicles/${vehicle.id}/maintenance`,
                { method: 'POST', body: JSON.stringify(newRecord) },
                newRecord
            );

            this.maintenanceLogs.unshift(newRecord);

            if (this.maintForm.hold_immediately) {
                vehicle.status = 'maintenance';
                vehicle.driver_id = null;
                vehicle.driver_name = null;
                vehicle.driver_code = null;
                vehicle.shift_window = null;
            }

            window.ArcticHeroUI.closeDrawer('vehicle-maintenance');
            notifyToast(`Maintenance scheduled for ${vehicle.name}: ${newRecord.service_type}.`);
        },

        async updateMaintenanceStatus(logId, nextStatus) {
            const log = this.maintenanceLogs.find((item) => Number(item.id) === Number(logId));
            if (!log) return;

            await fetchPhase2Endpoint(
                `/admin/api/maintenance/${logId}`,
                { method: 'PATCH', body: JSON.stringify({ status: nextStatus }) },
                { id: logId, status: nextStatus }
            );

            log.status = nextStatus;

            const vehicle = this.fleet.find((v) => Number(v.id) === Number(log.vehicle_id));
            if (vehicle) {
                if (nextStatus === 'in_progress') {
                    vehicle.status = 'maintenance';
                    vehicle.driver_id = null;
                    vehicle.driver_name = null;
                    vehicle.driver_code = null;
                    vehicle.shift_window = null;
                } else if (nextStatus === 'completed') {
                    const stillOpen = this.maintenanceLogs.some(
                        (m) => Number(m.vehicle_id) === Number(vehicle.id) && m.status === 'in_progress'
                    );
                    if (!stillOpen) {
                        vehicle.status = 'active';
                    }
                }
            }

            notifyToast(`${log.vehicle_name} maintenance marked ${formatLabel(nextStatus)}.`);
        },
    }));
}
