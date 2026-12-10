<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Driver management</h2>
            <a class="ah-btn ah-btn-primary" href="{{ route('admin.drivers.create') }}">Add driver <span aria-hidden="true">+</span></a>
        </div>
    </x-slot>

    <div
        class="ah-page"
        x-data="ahDriverDirectory(@js($allDrivers))"
    >
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Fleet & driver compliance"
                title="Drivers"
                subtitle="Manage driver profiles, shift availability, vehicle pairings, and statutory permit or certificate expiry dates."
            >
                <x-slot:actions>
                    <a class="ah-btn ah-btn-primary" href="{{ route('admin.drivers.create') }}">
                        Add a driver <span aria-hidden="true">+</span>
                    </a>
                </x-slot:actions>
            </x-ui.page-header>

            @if (session('success'))
                <x-ui.alert tone="success" :dismissible="true">{{ session('success') }}</x-ui.alert>
            @endif

            @if ($expiredDocsCount > 0)
                <x-ui.alert tone="warning" :dismissible="true">
                    <strong>Compliance action needed:</strong>
                    {{ $expiredDocsCount }} {{ \Illuminate\Support\Str::plural('document', $expiredDocsCount) }} expired and
                    {{ $expiringDocsCount }} expiring soon. Drivers with expired permits cannot be dispatched.
                </x-ui.alert>
            @endif

            <div class="ah-kpi-grid ah-kpi-cols-4">
                <x-ui.kpi-card
                    label="Registered drivers"
                    :value="$totalDrivers"
                    meta="Oulu operating roster"
                />
                <x-ui.kpi-card
                    label="Dispatch-ready"
                    :value="$activeDrivers"
                    tone="success"
                    meta="On duty or available"
                />
                <x-ui.kpi-card
                    label="Expiring soon"
                    :value="$expiringDocsCount"
                    tone="warning"
                    meta="Renewals due within 45 days"
                    :href="route('admin.drivers.index', ['compliance' => 'expiring_soon'])"
                    linkLabel="Review renewals"
                />
                <x-ui.kpi-card
                    label="Expired documents"
                    :value="$expiredDocsCount"
                    tone="danger"
                    meta="Blocked from dispatch"
                    :href="route('admin.drivers.index', ['compliance' => 'expired'])"
                    linkLabel="Resolve holds"
                />
            </div>

            <x-ui.data-table
                caption="Drivers matching the selected filters"
                label="Driver directory table"
                minWidth="920px"
            >
                <x-slot:toolbar>
                    <x-ui.filter-bar
                        :action="route('admin.drivers.index')"
                        :clearUrl="route('admin.drivers.index')"
                        :hasActiveFilters="request()->hasAny(['search', 'status', 'compliance'])"
                    >
                        <label class="min-w-56 flex-1 text-sm font-medium text-slate-700">
                            Search drivers
                            <input
                                class="mt-1 block min-h-10 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500"
                                type="search"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="Name, code, email, or license"
                            >
                        </label>

                        <label class="w-full sm:w-44 text-sm font-medium text-slate-700">
                            Shift status
                            <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" name="status">
                                <option value="">All statuses</option>
                                @foreach ($statuses as $statusOption)
                                    <option value="{{ $statusOption }}" @selected(request('status') === $statusOption)>
                                        {{ \Illuminate\Support\Str::headline($statusOption) }}
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="w-full sm:w-44 text-sm font-medium text-slate-700">
                            Compliance
                            <select class="mt-1 block min-h-10 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" name="compliance">
                                <option value="">All compliance states</option>
                                @foreach ($complianceOptions as $complianceOption)
                                    <option value="{{ $complianceOption }}" @selected(request('compliance') === $complianceOption)>
                                        {{ \Illuminate\Support\Str::headline($complianceOption) }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    </x-ui.filter-bar>
                </x-slot:toolbar>

                <x-slot:head>
                    <tr>
                        <th scope="col">Driver</th>
                        <th scope="col">License &amp; expiry</th>
                        <th scope="col">Shift status</th>
                        <th scope="col">Assigned vehicle</th>
                        <th scope="col">Compliance</th>
                        <th scope="col">Performance</th>
                        <th scope="col" class="text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @forelse ($drivers as $driver)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <span class="grid h-10 w-10 shrink-0 place-items-center bg-slate-900 text-sm font-bold text-yellow-300" aria-hidden="true">
                                    {{ collect(explode(' ', $driver['name']))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}
                                </span>
                                <div class="min-w-0">
                                    <a class="font-semibold text-slate-900 underline decoration-transparent underline-offset-4 hover:decoration-yellow-600" href="{{ route('admin.drivers.show', $driver['id']) }}">
                                        {{ $driver['name'] }}
                                    </a>
                                    <span class="mt-0.5 block text-xs text-slate-600">
                                        <span class="font-mono">{{ $driver['code'] }}</span> · {{ $driver['phone'] }}
                                    </span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="font-mono text-xs font-semibold text-slate-900">{{ $driver['license_number'] }}</span>
                            <span class="mt-1 block text-xs text-slate-600">Expires {{ \Illuminate\Support\Carbon::parse($driver['license_expires_at'])->format('M j, Y') }}</span>
                        </td>
                        <td>
                            <x-ui.status-badge :status="$driver['status']" />
                        </td>
                        <td>
                            @if ($driver['assigned_vehicle'])
                                <span class="font-medium text-slate-800">{{ $driver['assigned_vehicle'] }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500">{{ $driver['shift_zone'] }}</span>
                            @else
                                <span class="text-xs italic text-slate-500">Unassigned</span>
                            @endif
                        </td>
                        <td>
                            <div class="flex flex-col items-start gap-1">
                                <x-ui.status-badge :status="$driver['compliance_status']" />
                                <span class="text-xs text-slate-500">{{ count($driver['documents']) }} documents on file</span>
                            </div>
                        </td>
                        <td>
                            <span class="font-semibold text-slate-900">{{ number_format($driver['rating'], 1) }} ★</span>
                            <span class="mt-0.5 block text-xs text-slate-500">{{ $driver['completed_trips'] }} trips · {{ $driver['on_time_rate'] }}% on-time</span>
                        </td>
                        <td>
                            <div class="flex justify-end gap-3 whitespace-nowrap">
                                <button
                                    type="button"
                                    class="font-medium text-slate-800 underline decoration-yellow-500 underline-offset-4 hover:text-slate-950"
                                    @click="inspectDriver({{ $driver['id'] }})"
                                >
                                    Quick inspect
                                </button>
                                <a class="font-medium text-slate-800 underline decoration-yellow-500 underline-offset-4" href="{{ route('admin.drivers.show', $driver['id']) }}">
                                    Profile
                                </a>
                                <a class="font-medium text-slate-800 underline decoration-yellow-500 underline-offset-4" href="{{ route('admin.drivers.edit', $driver['id']) }}">
                                    Edit
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-ui.empty-state
                                mark="D"
                                title="No drivers match these filters"
                                message="Try clearing one of the filters or add a new driver to the Oulu roster."
                            >
                                <x-slot:actions>
                                    <a class="ah-btn ah-btn-secondary" href="{{ route('admin.drivers.index') }}">Clear filters</a>
                                    <a class="ah-btn ah-btn-primary" href="{{ route('admin.drivers.create') }}">Add driver</a>
                                </x-slot:actions>
                            </x-ui.empty-state>
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>

        {{-- Quick Inspect Slide-Over Drawer --}}
        <x-ui.drawer name="driver-inspect" eyebrow="Driver quick inspect" title="Driver details" size="md">
            <template x-if="selected">
                <div class="space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-4">
                        <div>
                            <p class="font-mono text-xs text-slate-500" x-text="selected.code"></p>
                            <p class="text-sm text-slate-700" x-text="selected.email"></p>
                            <p class="text-sm text-slate-700" x-text="selected.phone"></p>
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            <span class="ah-badge" :class="statusBadgeClass(selected.status)" x-text="formatLabel(selected.status)"></span>
                            <span class="text-xs text-slate-500" x-text="selected.shift_zone"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4 text-sm">
                        <div class="border border-slate-200 bg-slate-50 p-3">
                            <span class="block text-xs text-slate-500">Assigned vehicle</span>
                            <strong class="mt-1 block text-slate-900" x-text="selected.assigned_vehicle || 'Unassigned'"></strong>
                        </div>
                        <div class="border border-slate-200 bg-slate-50 p-3">
                            <span class="block text-xs text-slate-500">License number</span>
                            <strong class="mt-1 block font-mono text-slate-900" x-text="selected.license_number"></strong>
                        </div>
                    </div>

                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-700">Compliance documents</h3>
                            <span class="text-xs text-slate-500" x-text="selected.documents.length + ' files'"></span>
                        </div>
                        <ul class="divide-y divide-slate-200 border border-slate-200">
                            <template x-for="doc in selected.documents" :key="doc.id">
                                <li class="flex flex-wrap items-center justify-between gap-3 p-3 text-sm">
                                    <div>
                                        <strong class="block text-slate-900" x-text="doc.type"></strong>
                                        <span class="text-xs text-slate-500" x-text="doc.number + ' · Expires ' + doc.expires_at"></span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="ah-badge" :class="statusBadgeClass(doc.status)" x-text="formatLabel(doc.status)"></span>
                                        <button
                                            type="button"
                                            class="text-xs font-semibold text-slate-800 underline decoration-yellow-500 underline-offset-4"
                                            x-show="doc.status !== 'verified'"
                                            @click="markDocumentVerified(selected.id, doc.id)"
                                        >
                                            Verify
                                        </button>
                                    </div>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Quick shift status</label>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="stateOption in ['on_duty', 'available', 'off_duty', 'inactive']" :key="stateOption">
                                <button
                                    type="button"
                                    class="border px-3 py-1.5 text-xs font-semibold"
                                    :class="selected.status === stateOption ? 'border-slate-900 bg-slate-900 text-yellow-300' : 'border-slate-300 bg-white text-slate-700 hover:border-slate-900'"
                                    @click="updateDriverStatus(selected.id, stateOption)"
                                    x-text="formatLabel(stateOption)"
                                ></button>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            <x-slot:footer>
                <button type="button" class="ah-btn ah-btn-secondary" @click="$dispatch('close-drawer', 'driver-inspect')">Close</button>
                <a
                    class="ah-btn ah-btn-primary"
                    x-show="selected"
                    :href="selected ? '{{ url('/admin/drivers') }}/' + selected.id : '#'"
                >
                    Open full profile <span aria-hidden="true">→</span>
                </a>
            </x-slot:footer>
        </x-ui.drawer>
    </div>
</x-app-layout>
