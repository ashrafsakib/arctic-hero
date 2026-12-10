<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Driver profile</h2>
            <a class="ah-btn ah-btn-primary" href="{{ route('admin.drivers.edit', $driver['id']) }}">Edit driver</a>
        </div>
    </x-slot>

    <div
        class="ah-page"
        x-data="ahDriverProfile(@js($driver))"
    >
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Driver profile & compliance"
                :title="$driver['name']"
                :subtitle="$driver['code'] . ' · ' . $driver['shift_zone']"
                :breadcrumbs="[
                    ['label' => 'Admin', 'url' => route('admin.dashboard')],
                    ['label' => 'Drivers', 'url' => route('admin.drivers.index')],
                    ['label' => $driver['name']],
                ]"
            >
                <x-slot:actions>
                    <button
                        type="button"
                        class="ah-btn ah-btn-secondary"
                        @click="$dispatch('open-drawer', { name: 'upload-driver-doc', title: 'Upload compliance document' })"
                    >
                        Upload document +
                    </button>
                    <a class="ah-btn ah-btn-primary" href="{{ route('admin.drivers.edit', $driver['id']) }}">
                        Edit profile
                    </a>
                </x-slot:actions>
            </x-ui.page-header>

            @if (session('success'))
                <x-ui.alert tone="success" :dismissible="true">{{ session('success') }}</x-ui.alert>
            @endif

            {{-- Driver Overview Summary --}}
            <section class="grid gap-6 lg:grid-cols-[minmax(0,1.4fr)_minmax(280px,0.8fr)]">
                <div class="ah-card p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-5">
                        <div class="flex items-center gap-4">
                            <span class="grid h-14 w-14 shrink-0 place-items-center bg-slate-900 text-lg font-bold text-yellow-300" aria-hidden="true">
                                {{ collect(explode(' ', $driver['name']))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}
                            </span>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-slate-600">{{ $driver['code'] }}</span>
                                    <span class="ah-badge" :class="statusBadgeClass(driver.status)" x-text="formatLabel(driver.status)"></span>
                                    <span class="ah-badge" :class="statusBadgeClass(computedCompliance)" x-text="'Compliance: ' + formatLabel(computedCompliance)"></span>
                                </div>
                                <p class="mt-1.5 text-sm text-slate-700">{{ $driver['email'] }} · {{ $driver['phone'] }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">Languages: {{ $driver['languages'] }} · Joined {{ \Illuminate\Support\Carbon::parse($driver['joined_at'])->format('M j, Y') }}</p>
                            </div>
                        </div>

                        <div class="flex flex-col items-end gap-1">
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Shift availability</span>
                            <select
                                class="min-h-9 border-slate-300 text-xs font-semibold focus:border-yellow-600 focus:ring-yellow-500"
                                aria-label="Change driver shift status"
                                x-model="driver.status"
                                @change="onShiftStatusChange()"
                            >
                                <option value="on_duty">On duty</option>
                                <option value="available">Available</option>
                                <option value="off_duty">Off duty</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <dl class="mt-5 grid gap-4 sm:grid-cols-4">
                        <div class="border border-slate-200 bg-slate-50 p-3.5">
                            <dt class="text-xs text-slate-500">Passenger rating</dt>
                            <dd class="mt-1 text-xl font-bold text-slate-900">{{ number_format($driver['rating'], 1) }} ★</dd>
                        </div>
                        <div class="border border-slate-200 bg-slate-50 p-3.5">
                            <dt class="text-xs text-slate-500">Completed trips</dt>
                            <dd class="mt-1 text-xl font-bold text-slate-900">{{ $driver['completed_trips'] }}</dd>
                        </div>
                        <div class="border border-slate-200 bg-slate-50 p-3.5">
                            <dt class="text-xs text-slate-500">On-time arrival</dt>
                            <dd class="mt-1 text-xl font-bold text-emerald-800">{{ $driver['on_time_rate'] }}%</dd>
                        </div>
                        <div class="border border-slate-200 bg-slate-50 p-3.5">
                            <dt class="text-xs text-slate-500">Documents on file</dt>
                            <dd class="mt-1 text-xl font-bold text-slate-900" x-text="documents.length">{{ count($driver['documents']) }}</dd>
                        </div>
                    </dl>
                </div>

                <x-ui.card eyebrow="Vehicle & emergency" title="Operational pairing">
                    <dl class="space-y-4 text-sm">
                        <div class="border-b border-slate-100 pb-3">
                            <dt class="text-xs text-slate-500">Assigned vehicle</dt>
                            <dd class="mt-1 font-semibold text-slate-900">{{ $driver['assigned_vehicle'] ?: 'No vehicle currently assigned' }}</dd>
                        </div>
                        <div class="border-b border-slate-100 pb-3">
                            <dt class="text-xs text-slate-500">Driver license</dt>
                            <dd class="mt-1 font-mono font-semibold text-slate-900">{{ $driver['license_number'] }}</dd>
                            <dd class="mt-0.5 text-xs text-slate-500">Valid until {{ \Illuminate\Support\Carbon::parse($driver['license_expires_at'])->format('M j, Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Emergency contact</dt>
                            <dd class="mt-1 font-medium text-slate-900">{{ $driver['emergency_contact'] ?: 'Not provided' }}</dd>
                        </div>
                    </dl>
                </x-ui.card>
            </section>

            {{-- Tabbed Detail Workspace --}}
            <x-ui.tabs
                label="Driver detail sections"
                initial="documents"
                :tabs="[
                    ['id' => 'documents', 'label' => 'Compliance documents', 'count' => count($driver['documents'])],
                    ['id' => 'profile', 'label' => 'Profile & notes'],
                    ['id' => 'trips', 'label' => 'Recent trips', 'count' => count($driver['recent_trips'])],
                ]"
            >
                {{-- Tab 1: Compliance Documents --}}
                <div
                    id="panel-documents"
                    role="tabpanel"
                    aria-labelledby="tab-documents"
                    x-show="isActive('documents')"
                >
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">Driver document vault</h3>
                            <p class="text-xs text-slate-600">Track taxi permits, winter driving certificates, medical clearances, and expiry renewals.</p>
                        </div>
                        <button
                            type="button"
                            class="ah-btn ah-btn-dark"
                            @click="$dispatch('open-drawer', { name: 'upload-driver-doc', title: 'Upload compliance document' })"
                        >
                            + Add document
                        </button>
                    </div>

                    <div class="ah-table-region border border-slate-200" tabindex="0" role="region" aria-label="Driver compliance documents table">
                        <table class="ah-table" style="min-width: 720px;">
                            <caption class="sr-only">Compliance documents uploaded for {{ $driver['name'] }}</caption>
                            <thead>
                                <tr>
                                    <th scope="col">Document type</th>
                                    <th scope="col">Reference</th>
                                    <th scope="col">Issued</th>
                                    <th scope="col">Expires</th>
                                    <th scope="col">Status</th>
                                    <th scope="col" class="text-right">Verification</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="doc in documents" :key="doc.id">
                                    <tr>
                                        <td>
                                            <strong class="block text-slate-900" x-text="doc.type"></strong>
                                            <span class="font-mono text-xs text-slate-500" x-text="doc.file_name"></span>
                                        </td>
                                        <td class="font-mono text-xs font-semibold text-slate-800" x-text="doc.number"></td>
                                        <td class="text-slate-600" x-text="doc.issued_at"></td>
                                        <td class="font-medium text-slate-900" x-text="doc.expires_at"></td>
                                        <td>
                                            <span class="ah-badge" :class="statusBadgeClass(doc.status)" x-text="formatLabel(doc.status)"></span>
                                        </td>
                                        <td class="text-right">
                                            <div class="flex justify-end gap-3 whitespace-nowrap text-xs font-semibold">
                                                <button
                                                    type="button"
                                                    class="text-emerald-800 underline underline-offset-4 hover:text-emerald-950"
                                                    x-show="doc.status !== 'verified'"
                                                    @click="setDocumentStatus(doc.id, 'verified')"
                                                >
                                                    Mark verified
                                                </button>
                                                <button
                                                    type="button"
                                                    class="text-amber-800 underline underline-offset-4 hover:text-amber-950"
                                                    x-show="doc.status === 'verified'"
                                                    @click="setDocumentStatus(doc.id, 'expiring_soon')"
                                                >
                                                    Flag renewal
                                                </button>
                                                <button
                                                    type="button"
                                                    class="text-red-800 underline underline-offset-4 hover:text-red-950"
                                                    @click="removeDocument(doc.id)"
                                                >
                                                    Remove
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Tab 2: Profile & Notes --}}
                <div
                    id="panel-profile"
                    role="tabpanel"
                    aria-labelledby="tab-profile"
                    x-show="isActive('profile')"
                    x-cloak
                >
                    <dl class="grid gap-6 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Operating zone</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ $driver['shift_zone'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tourist languages</dt>
                            <dd class="mt-1 text-sm font-medium text-slate-900">{{ $driver['languages'] }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dispatch &amp; safety notes</dt>
                            <dd class="mt-2 border border-slate-200 bg-slate-50 p-4 text-sm leading-relaxed text-slate-700">
                                {{ $driver['notes'] ?: 'No operational notes recorded yet.' }}
                            </dd>
                        </div>
                    </dl>
                </div>

                {{-- Tab 3: Recent Trips --}}
                <div
                    id="panel-trips"
                    role="tabpanel"
                    aria-labelledby="tab-trips"
                    x-show="isActive('trips')"
                    x-cloak
                >
                    @if (empty($driver['recent_trips']))
                        <x-ui.empty-state mark="T" title="No recent trips" message="Assigned bookings will appear here once dispatched." />
                    @else
                        <div class="ah-table-region border border-slate-200" tabindex="0" role="region" aria-label="Driver recent trips table">
                            <table class="ah-table" style="min-width: 640px;">
                                <caption class="sr-only">Recent trips completed or assigned to {{ $driver['name'] }}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Booking</th>
                                        <th scope="col">Scheduled</th>
                                        <th scope="col">Route</th>
                                        <th scope="col">Status</th>
                                        <th scope="col" class="text-right">Fare</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($driver['recent_trips'] as $trip)
                                        <tr>
                                            <td class="font-mono text-xs font-semibold text-slate-900">{{ $trip['code'] }}</td>
                                            <td class="whitespace-nowrap text-slate-700">{{ $trip['date'] }}</td>
                                            <td class="text-slate-800">{{ $trip['route'] }}</td>
                                            <td><x-ui.status-badge :status="$trip['status']" /></td>
                                            <td class="text-right font-semibold text-slate-900">€{{ number_format($trip['fare'], 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </x-ui.tabs>
        </div>

        {{-- Upload Compliance Document Drawer --}}
        <x-ui.drawer name="upload-driver-doc" eyebrow="Compliance vault" title="Upload compliance document" size="md">
            <form class="space-y-4" @submit.prevent="addDocument()">
                <label class="block text-sm font-medium text-slate-700">
                    Document type <span class="text-red-700">*</span>
                    <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model="newDoc.type" required>
                        <option value="Taxi Driver Permit">Taxi Driver Permit</option>
                        <option value="Winter Driving Certificate">Winter Driving Certificate</option>
                        <option value="Medical Clearance">Medical Clearance</option>
                        <option value="First Aid & Tourist Safety">First Aid &amp; Tourist Safety</option>
                        <option value="Background Check">Background Check</option>
                    </select>
                </label>

                <label class="block text-sm font-medium text-slate-700">
                    Document reference number <span class="text-red-700">*</span>
                    <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm uppercase focus:border-yellow-600 focus:ring-yellow-500" type="text" x-model="newDoc.number" placeholder="TDP-9920" required>
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-medium text-slate-700">
                        Issued date <span class="text-red-700">*</span>
                        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="date" x-model="newDoc.issued_at" required>
                    </label>
                    <label class="block text-sm font-medium text-slate-700">
                        Expiry date <span class="text-red-700">*</span>
                        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="date" x-model="newDoc.expires_at" required>
                    </label>
                </div>

                <label class="block text-sm font-medium text-slate-700">
                    Verification status
                    <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" x-model="newDoc.status">
                        <option value="verified">Verified</option>
                        <option value="pending">Pending review</option>
                        <option value="expiring_soon">Expiring soon</option>
                    </select>
                </label>

                <label class="block text-sm font-medium text-slate-700">
                    Document file <span class="font-normal text-slate-500">PDF, JPG or PNG · max 10 MB</span>
                    <input
                        class="mt-1 block w-full border border-slate-300 bg-white text-sm text-slate-700 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-semibold"
                        type="file"
                        accept=".pdf,image/jpeg,image/png"
                        @change="newDoc.file_name = $event.target.files[0]?.name || 'document-upload.pdf'"
                    >
                </label>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-200">
                    <button type="button" class="ah-btn ah-btn-secondary" @click="$dispatch('close-drawer', 'upload-driver-doc')">Cancel</button>
                    <button type="submit" class="ah-btn ah-btn-primary">Save document</button>
                </div>
            </form>
        </x-ui.drawer>
    </div>
</x-app-layout>
