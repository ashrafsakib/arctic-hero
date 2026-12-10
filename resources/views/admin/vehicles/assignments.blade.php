<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Vehicle assignments &amp; maintenance</h2>
            <a class="ah-btn ah-btn-secondary" href="{{ route('admin.vehicles.index') }}">← Vehicle inventory</a>
        </div>
    </x-slot>

    <div
        class="ah-page"
        x-data="ahVehicleWorkbench(@js($fleet), @js($drivers), @js($maintenanceLogs))"
    >
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Fleet operations · Phase 2"
                title="Vehicle assignments &amp; maintenance"
                subtitle="Pair dispatch-ready vehicles with compliant drivers, monitor winter service intervals, and schedule workshop maintenance without dispatch conflicts."
                :breadcrumbs="[
                    ['label' => 'Admin', 'url' => route('admin.dashboard')],
                    ['label' => 'Fleet management', 'url' => route('admin.vehicles.index')],
                    ['label' => 'Assignments & maintenance'],
                ]"
            >
                <x-slot:actions>
                    <button
                        type="button"
                        class="ah-btn ah-btn-secondary"
                        @click="openMaintenanceDrawer()"
                    >
                        Schedule maintenance +
                    </button>
                    <button
                        type="button"
                        class="ah-btn ah-btn-primary"
                        @click="openAssignDrawer(fleet[0]?.id)"
                    >
                        Assign driver <span aria-hidden="true">→</span>
                    </button>
                </x-slot:actions>
            </x-ui.page-header>

            {{-- Live Fleet Operations KPI Strip --}}
            <div class="ah-kpi-grid ah-kpi-cols-4">
                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Fleet readiness</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value tone-success" x-text="readinessPercent + '%'">{{ $readinessPercent }}%</strong>
                        <span class="ah-badge ah-badge-success" x-text="activeCount + '/' + fleet.length + ' active'"></span>
                    </div>
                    <p class="ah-kpi-meta">Active vehicles cleared for Oulu dispatch</p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Driver-assigned vehicles</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value" x-text="assignedCount">{{ $assignedCount }}</strong>
                    </div>
                    <p class="ah-kpi-meta">Currently paired for shift coverage</p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Standby / unassigned</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value tone-info" x-text="unassignedActiveCount">{{ $unassignedCount }}</strong>
                    </div>
                    <p class="ah-kpi-meta">Active vehicles ready for pairing</p>
                </article>

                <article class="ah-kpi-card">
                    <p class="ah-kpi-label">Open maintenance items</p>
                    <div class="ah-kpi-value-row">
                        <strong class="ah-kpi-value tone-warning" x-text="openMaintenanceCount">{{ $maintenanceDueCount }}</strong>
                    </div>
                    <p class="ah-kpi-meta">Scheduled, in-service, or overdue tasks</p>
                </article>
            </div>

            {{-- Tabbed Fleet Workbench --}}
            <x-ui.tabs
                label="Vehicle assignment and maintenance sections"
                initial="assignments"
                :tabs="[
                    ['id' => 'assignments', 'label' => 'Driver-vehicle assignments', 'count' => $totalVehicles],
                    ['id' => 'maintenance', 'label' => 'Maintenance schedule & logs', 'count' => count($maintenanceLogs)],
                    ['id' => 'utilization', 'label' => 'Utilization & winter readiness'],
                ]"
            >
                {{-- TAB 1: Driver-to-Vehicle Assignment Board --}}
                <div
                    id="panel-assignments"
                    role="tabpanel"
                    aria-labelledby="tab-assignments"
                    x-show="isActive('assignments')"
                >
                    <div class="mb-4 flex flex-wrap items-end gap-3 border-b border-slate-200 pb-4">
                        <label class="min-w-56 flex-1 text-sm font-medium text-slate-700">
                            Search vehicles or drivers
                            <input
                                class="mt-1 block min-h-10 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
                                type="search"
                                x-model="assignmentSearch"
                                placeholder="Vehicle name, plate, driver name, or shift"
                            >
                        </label>
                        <label class="w-full sm:w-48 text-sm font-medium text-slate-700">
                            Assignment filter
                            <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model="assignmentFilter">
                                <option value="all">All vehicles</option>
                                <option value="assigned">Assigned to driver</option>
                                <option value="unassigned">Unassigned (active)</option>
                                <option value="maintenance">In maintenance</option>
                            </select>
                        </label>
                        <button
                            type="button"
                            class="min-h-10 px-3 text-sm font-medium text-slate-700 underline underline-offset-4"
                            x-show="assignmentSearch || assignmentFilter !== 'all'"
                            @click="assignmentSearch = ''; assignmentFilter = 'all'"
                        >
                            Reset
                        </button>
                    </div>

                    <div class="ah-table-region border border-slate-200" tabindex="0" role="region" aria-label="Vehicle assignments table">
                        <table class="ah-table" style="min-width: 880px;">
                            <caption class="sr-only">Vehicle to driver assignment schedule and operating status</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Vehicle</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Assigned driver &amp; shift</th>
                                    <th scope="col">Next service</th>
                                    <th scope="col" class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="vehicle in filteredFleet" :key="vehicle.id">
                                    <tr>
                                        <td>
                                            <a class="font-semibold text-slate-900 underline decoration-transparent underline-offset-4 hover:decoration-yellow-600" :href="vehicle.show_url" x-text="vehicle.name"></a>
                                            <span class="mt-0.5 block text-xs text-slate-600">
                                                <span class="font-mono font-semibold text-slate-800" x-text="vehicle.registration_number"></span>
                                                · <span x-text="vehicle.vehicle_type"></span> (<span x-text="vehicle.capacity"></span>)
                                            </span>
                                        </td>
                                        <td>
                                            <span class="ah-badge" :class="statusBadgeClass(vehicle.status)" x-text="formatLabel(vehicle.status)"></span>
                                        </td>
                                        <td>
                                            <template x-if="vehicle.driver_name">
                                                <div>
                                                    <strong class="text-slate-900" x-text="vehicle.driver_name"></strong>
                                                    <span class="ml-1 font-mono text-xs text-slate-500" x-text="vehicle.driver_code"></span>
                                                    <span class="mt-0.5 block text-xs text-slate-600" x-text="vehicle.shift_window"></span>
                                                </div>
                                            </template>
                                            <template x-if="!vehicle.driver_name">
                                                <div>
                                                    <span class="text-xs italic text-slate-500" x-text="vehicle.status === 'maintenance' ? 'Held in workshop' : 'Unassigned standby'"></span>
                                                </div>
                                            </template>
                                        </td>
                                        <td>
                                            <span class="block text-sm font-medium text-slate-900" x-text="vehicle.next_service_date"></span>
                                            <span
                                                class="mt-0.5 block text-xs"
                                                :class="vehicle.odometer_km >= vehicle.next_service_km ? 'font-semibold text-red-700' : 'text-slate-500'"
                                                x-text="serviceKmLabel(vehicle)"
                                            ></span>
                                        </td>
                                        <td class="text-right">
                                            <div class="flex justify-end gap-3 whitespace-nowrap text-xs font-semibold">
                                                <button
                                                    type="button"
                                                    class="text-slate-900 underline decoration-yellow-500 underline-offset-4 hover:text-yellow-800 disabled:opacity-40"
                                                    :disabled="vehicle.status !== 'active'"
                                                    @click="openAssignDrawer(vehicle.id)"
                                                    x-text="vehicle.driver_name ? 'Reassign' : 'Assign driver'"
                                                ></button>
                                                <button
                                                    type="button"
                                                    class="text-red-800 underline underline-offset-4 hover:text-red-950"
                                                    x-show="vehicle.driver_name"
                                                    @click="unassignDriver(vehicle.id)"
                                                >
                                                    Unassign
                                                </button>
                                                <button
                                                    type="button"
                                                    class="text-slate-700 underline underline-offset-4 hover:text-slate-950"
                                                    @click="openMaintenanceDrawer(vehicle.id)"
                                                >
                                                    Log service
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="filteredFleet.length === 0">
                                    <td colspan="5" class="py-10 text-center text-sm text-slate-600">
                                        No vehicles match the selected assignment filter.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 2: Maintenance Schedule & Service Logs --}}
                <div
                    id="panel-maintenance"
                    role="tabpanel"
                    aria-labelledby="tab-maintenance"
                    x-show="isActive('maintenance')"
                    x-cloak
                >
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter maintenance by status">
                            <template x-for="opt in ['all', 'in_progress', 'overdue', 'scheduled', 'completed']" :key="opt">
                                <button
                                    type="button"
                                    class="border px-3 py-1.5 text-xs font-semibold"
                                    :class="maintenanceFilter === opt ? 'border-slate-900 bg-slate-900 text-yellow-300' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-900'"
                                    @click="maintenanceFilter = opt"
                                    x-text="opt === 'all' ? 'All records' : formatLabel(opt)"
                                ></button>
                            </template>
                        </div>

                        <button type="button" class="ah-btn ah-btn-dark" @click="openMaintenanceDrawer()">
                            + Schedule service
                        </button>
                    </div>

                    <div class="ah-table-region border border-slate-200" tabindex="0" role="region" aria-label="Vehicle maintenance table">
                        <table class="ah-table" style="min-width: 880px;">
                            <caption class="sr-only">Scheduled and completed vehicle maintenance records</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Vehicle</th>
                                    <th scope="col">Service task</th>
                                    <th scope="col">Priority</th>
                                    <th scope="col">Date &amp; workshop</th>
                                    <th scope="col">Est. cost</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-right">Workflow</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="log in filteredMaintenance" :key="log.id">
                                    <tr>
                                        <td>
                                            <strong class="block text-slate-900" x-text="log.vehicle_name"></strong>
                                            <span class="font-mono text-xs text-slate-500" x-text="log.registration"></span>
                                        </td>
                                        <td class="max-w-xs">
                                            <strong class="block text-slate-900" x-text="log.service_type"></strong>
                                            <span class="mt-0.5 block text-xs text-slate-500" x-text="log.notes"></span>
                                        </td>
                                        <td>
                                            <span class="ah-badge" :class="priorityBadgeClass(log.priority)" x-text="formatLabel(log.priority)"></span>
                                        </td>
                                        <td>
                                            <span class="block font-medium text-slate-900" x-text="log.scheduled_date"></span>
                                            <span class="mt-0.5 block text-xs text-slate-500" x-text="log.workshop"></span>
                                        </td>
                                        <td class="whitespace-nowrap font-mono font-semibold text-slate-900" x-text="'€' + Number(log.estimated_cost).toFixed(2)"></td>
                                        <td>
                                            <span class="ah-badge" :class="statusBadgeClass(log.status)" x-text="formatLabel(log.status)"></span>
                                        </td>
                                        <td class="text-right">
                                            <div class="flex justify-end gap-3 whitespace-nowrap text-xs font-semibold">
                                                <button
                                                    type="button"
                                                    class="text-amber-800 underline underline-offset-4 hover:text-amber-950"
                                                    x-show="log.status === 'scheduled' || log.status === 'overdue'"
                                                    @click="updateMaintenanceStatus(log.id, 'in_progress')"
                                                >
                                                    Start service
                                                </button>
                                                <button
                                                    type="button"
                                                    class="text-emerald-800 underline underline-offset-4 hover:text-emerald-950"
                                                    x-show="log.status !== 'completed'"
                                                    @click="updateMaintenanceStatus(log.id, 'completed')"
                                                >
                                                    Mark done
                                                </button>
                                                <span class="text-slate-400" x-show="log.status === 'completed'">Archived</span>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- TAB 3: Utilization & Winter Readiness --}}
                <div
                    id="panel-utilization"
                    role="tabpanel"
                    aria-labelledby="tab-utilization"
                    x-show="isActive('utilization')"
                    x-cloak
                >
                    <div class="grid gap-4 md:grid-cols-2">
                        <template x-for="vehicle in fleet" :key="'util-' + vehicle.id">
                            <article class="border border-slate-200 bg-slate-50 p-5">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-base font-semibold text-slate-900" x-text="vehicle.name"></h3>
                                        <p class="text-xs text-slate-600">
                                            <span class="font-mono font-semibold" x-text="vehicle.registration_number"></span>
                                            · <span x-text="vehicle.brand_model"></span>
                                        </p>
                                    </div>
                                    <span class="ah-badge" :class="statusBadgeClass(vehicle.status)" x-text="formatLabel(vehicle.status)"></span>
                                </div>

                                <div class="mt-4">
                                    <div class="flex justify-between text-xs font-medium text-slate-600">
                                        <span>Daily shift utilization</span>
                                        <span class="font-mono font-semibold text-slate-900" x-text="vehicle.utilization_pct + '% · ' + vehicle.trips_today + ' trips today'"></span>
                                    </div>
                                    <div class="mt-1.5 h-2 w-full bg-slate-200">
                                        <div class="h-full bg-slate-900" :style="'width: ' + vehicle.utilization_pct + '%'"></div>
                                    </div>
                                </div>

                                <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-200 pt-3 text-xs">
                                    <div>
                                        <dt class="text-slate-500">Winter tire equipment</dt>
                                        <dd class="mt-0.5 font-semibold text-slate-900" x-text="vehicle.winter_tires"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-slate-500">Odometer / next service</dt>
                                        <dd class="mt-0.5 font-mono font-semibold text-slate-900" x-text="vehicle.odometer_km.toLocaleString() + ' / ' + vehicle.next_service_km.toLocaleString() + ' km'"></dd>
                                    </div>
                                </dl>
                            </article>
                        </template>
                    </div>
                </div>
            </x-ui.tabs>
        </div>

        {{-- DRAWER 1: Assign Driver to Vehicle --}}
        <x-ui.drawer name="vehicle-assign" eyebrow="Fleet assignment" title="Assign driver to vehicle" size="md">
            <form class="space-y-4" @submit.prevent="saveAssignment()">
                <label class="block text-sm font-medium text-slate-700">
                    Vehicle <span class="text-red-700">*</span>
                    <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model.number="assignForm.vehicle_id" required>
                        <template x-for="v in fleet" :key="'opt-v-' + v.id">
                            <option :value="v.id" :disabled="v.status !== 'active'" x-text="v.name + ' (' + v.registration_number + ')' + (v.status !== 'active' ? ' — ' + formatLabel(v.status) : '')"></option>
                        </template>
                    </select>
                </label>

                <label class="block text-sm font-medium text-slate-700">
                    Driver <span class="text-red-700">*</span>
                    <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model.number="assignForm.driver_id" required>
                        <option value="">Choose a driver</option>
                        <template x-for="d in drivers" :key="'opt-d-' + d.id">
                            <option :value="d.id" x-text="d.name + ' (' + d.code + ') · ' + formatLabel(d.compliance)"></option>
                        </template>
                    </select>
                </label>

                {{-- Real-Time Compliance / Conflict Checks --}}
                <div class="ah-alert tone-danger" role="alert" x-show="selectedDriverBlocked">
                    <strong>Compliance block:</strong> This driver has an expired permit and cannot be assigned until compliance documents are renewed.
                </div>

                <div class="ah-alert tone-warning" role="alert" x-show="!selectedDriverBlocked && driverConflictVehicle">
                    <strong>Reassignment notice:</strong> This driver is currently paired with <strong x-text="driverConflictVehicle?.name"></strong>. Saving will move them to the selected vehicle.
                </div>

                <label class="block text-sm font-medium text-slate-700">
                    Shift window <span class="text-red-700">*</span>
                    <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model="assignForm.shift_window" required>
                        <option value="Morning (06:00–14:00)">Morning (06:00–14:00)</option>
                        <option value="Day (10:00–18:00)">Day (10:00–18:00)</option>
                        <option value="Evening (14:00–22:00)">Evening (14:00–22:00)</option>
                        <option value="Night (22:00–06:00)">Night (22:00–06:00)</option>
                    </select>
                </label>

                <label class="block text-sm font-medium text-slate-700">
                    Handover notes
                    <textarea class="mt-1 block w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" rows="3" x-model="assignForm.notes" placeholder="Key locker number, fuel/EV charge state, airport queue notes"></textarea>
                </label>

                <div class="flex justify-end gap-3 border-t border-slate-200 pt-4">
                    <button type="button" class="ah-btn ah-btn-secondary" @click="$dispatch('close-drawer', 'vehicle-assign')">Cancel</button>
                    <button type="submit" class="ah-btn ah-btn-primary disabled:opacity-50" :disabled="selectedDriverBlocked || !assignForm.driver_id">
                        Confirm assignment
                    </button>
                </div>
            </form>
        </x-ui.drawer>

        {{-- DRAWER 2: Schedule Vehicle Maintenance --}}
        <x-ui.drawer name="vehicle-maintenance" eyebrow="Workshop & service" title="Schedule maintenance" size="md">
            <form class="space-y-4" @submit.prevent="saveMaintenance()">
                <label class="block text-sm font-medium text-slate-700">
                    Vehicle <span class="text-red-700">*</span>
                    <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model.number="maintForm.vehicle_id" required>
                        <template x-for="v in fleet" :key="'opt-mv-' + v.id">
                            <option :value="v.id" x-text="v.name + ' (' + v.registration_number + ')'"></option>
                        </template>
                    </select>
                </label>

                <label class="block text-sm font-medium text-slate-700">
                    Service description <span class="text-red-700">*</span>
                    <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="text" x-model="maintForm.service_type" placeholder="Studded tire rotation & brake check" required>
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-medium text-slate-700">
                        Priority
                        <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model="maintForm.priority">
                            <option value="low">Low</option>
                            <option value="moderate">Moderate</option>
                            <option value="high">High</option>
                        </select>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">
                        Scheduled date <span class="text-red-700">*</span>
                        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="date" x-model="maintForm.scheduled_date" required>
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-medium text-slate-700">
                        Workshop / bay <span class="text-red-700">*</span>
                        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="text" x-model="maintForm.workshop" placeholder="Oulu AutoHuolto" required>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">
                        Estimated cost (€)
                        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="number" min="0" step="0.01" x-model.number="maintForm.estimated_cost">
                    </label>
                </div>

                <label class="flex items-center gap-2.5 border border-slate-200 bg-slate-50 p-3 text-sm text-slate-800">
                    <input type="checkbox" class="border-slate-400 text-slate-900 focus:ring-yellow-500" x-model="maintForm.hold_immediately">
                    <span>Place vehicle in <strong>maintenance hold</strong> immediately (unassigns active shift)</span>
                </label>

                <label class="block text-sm font-medium text-slate-700">
                    Service notes
                    <textarea class="mt-1 block w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" rows="3" x-model="maintForm.notes" placeholder="Parts required, winter readiness items, or driver-reported symptoms"></textarea>
                </label>

                <div class="flex justify-end gap-3 border-t border-slate-200 pt-4">
                    <button type="button" class="ah-btn ah-btn-secondary" @click="$dispatch('close-drawer', 'vehicle-maintenance')">Cancel</button>
                    <button type="submit" class="ah-btn ah-btn-primary">Save maintenance task</button>
                </div>
            </form>
        </x-ui.drawer>
    </div>
</x-app-layout>
