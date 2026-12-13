<x-app-layout>
    <div class="ah-page">
        <div class="ah-container ah-stack">
            @if (! $driver)
                <x-ui.alert tone="warning">
                    <strong>Driver profile not linked:</strong> Your account is enabled for the Driver Portal, but an administrator has not linked a driver roster profile to <code>{{ Auth::user()->email }}</code> yet.
                </x-ui.alert>
            @else
                {{-- Mobile-First Driver Shift Header --}}
                <section class="border border-slate-900 bg-[#18313a] p-6 text-white">
                    <div class="flex flex-wrap items-start justify-between gap-5">
                        <div>
                            <p class="ah-eyebrow text-yellow-300">Driver Portal · {{ $driver->code }}</p>
                            <h1 class="mt-1.5 text-3xl font-semibold uppercase tracking-tight" style="font-family: var(--ah-font-display);">
                                {{ $driver->name }}
                            </h1>
                            <p class="mt-1 text-sm text-white/80">
                                {{ $driver->shift_zone ?: 'Oulu City & Airport' }} · License {{ $driver->license_number }}
                            </p>
                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <x-ui.status-badge :status="$driver->status" />
                                <x-ui.status-badge :status="$driver->compliance_status">
                                    Compliance: {{ \Illuminate\Support\Str::headline($driver->compliance_status) }}
                                </x-ui.status-badge>
                            </div>
                        </div>

                        <form method="post" action="{{ route('driver.availability.update') }}" class="flex flex-wrap items-end gap-2 bg-black/25 p-3.5 border border-white/15">
                            @csrf
                            @method('PATCH')
                            <label class="text-xs font-semibold uppercase tracking-wider text-yellow-300">
                                Shift status
                                <select
                                    name="status"
                                    class="mt-1 block min-h-11 border-white/25 bg-slate-900 text-sm text-white focus:border-yellow-400 focus:ring-yellow-400"
                                    aria-label="Update your shift availability"
                                >
                                    <option value="on_duty" @selected($driver->status === 'on_duty')>On duty</option>
                                    <option value="available" @selected($driver->status === 'available')>Available</option>
                                    <option value="off_duty" @selected($driver->status === 'off_duty')>Off duty</option>
                                </select>
                            </label>
                            <button type="submit" class="ah-btn ah-btn-primary min-h-11 text-xs">Update shift</button>
                        </form>
                    </div>
                </section>

                @if (session('success'))
                    <x-ui.alert tone="success" :dismissible="true">{{ session('success') }}</x-ui.alert>
                @endif

                @if ($errors->any())
                    <x-ui.alert tone="danger" :dismissible="true">{{ $errors->first() }}</x-ui.alert>
                @endif

                @if ($complianceAlerts->isNotEmpty())
                    <x-ui.alert tone="warning">
                        <strong>Compliance renewal notice:</strong>
                        {{ $complianceAlerts->count() }} {{ \Illuminate\Support\Str::plural('document', $complianceAlerts->count()) }} need attention:
                        {{ $complianceAlerts->map(fn ($d) => "{$d->document_type} ({$d->expires_at?->format('M j, Y')})")->implode(', ') }}.
                    </x-ui.alert>
                @endif

                {{-- KPI Strip --}}
                <div class="ah-kpi-grid ah-kpi-cols-4">
                    <x-ui.kpi-card label="Today's active rides" :value="$todayRides->count()" tone="info" meta="Assigned for today" />
                    <x-ui.kpi-card label="Upcoming rides" :value="$upcomingRides->count()" meta="Scheduled next days" />
                    <x-ui.kpi-card label="Completed trips" :value="$completedCount" tone="success" meta="Lifetime dispatched rides" />
                    <x-ui.kpi-card label="Driver rating" :value="number_format((float) $driver->rating, 1) . ' ★'" :meta="$driver->on_time_rate . '% on-time arrival'" />
                </div>

                <div class="grid gap-6 lg:grid-cols-[minmax(0,1.55fr)_minmax(280px,0.85fr)]">
                    {{-- Left: Today's & Upcoming Dispatched Trips --}}
                    <div class="space-y-6">
                        <x-ui.card eyebrow="Active shift queue" title="Today's dispatched rides" subtitle="Tap a status button to progress the trip and automatically notify your passenger.">
                            @forelse ($todayRides as $ride)
                                @php
                                    $stage = $ride->dispatch_status ?: 'dispatched';
                                @endphp
                                <article class="mb-4 border border-slate-200 bg-slate-50/70 p-4 last:mb-0">
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="bg-slate-900 px-2.5 py-1 font-mono text-xs font-bold text-yellow-300">
                                                {{ substr((string) $ride->booking_time, 0, 5) }}
                                            </span>
                                            <strong class="font-mono text-xs text-slate-900">{{ $ride->booking_code }}</strong>
                                            <x-ui.status-badge :status="$stage" />
                                        </div>
                                        <strong class="font-mono text-sm text-slate-900">€{{ number_format((float) $ride->total_fare, 2) }}</strong>
                                    </div>

                                    <div class="mt-3 space-y-1.5 text-sm">
                                        <p class="font-semibold text-slate-900">
                                            <span>{{ $ride->pickup_address }}</span>
                                            <span class="mx-1 text-yellow-700">→</span>
                                            <span>{{ $ride->destination_address }}</span>
                                        </p>
                                        <p class="text-xs text-slate-600">
                                            Passenger: <strong class="text-slate-900">{{ $ride->customer?->name ?? 'Guest' }}</strong>
                                            @if ($ride->customer?->phone)
                                                · <a class="font-semibold text-slate-900 underline decoration-yellow-600 underline-offset-2" href="tel:{{ $ride->customer->phone }}">{{ $ride->customer->phone }}</a>
                                            @endif
                                            · {{ $ride->passengers }} pax, {{ $ride->luggage_count }} bags
                                        </p>
                                        @if ($ride->customer_notes || $ride->dispatch_notes)
                                            <p class="border-l-2 border-yellow-500 bg-white px-3 py-2 text-xs text-slate-700">
                                                {{ $ride->dispatch_notes ?: $ride->customer_notes }}
                                            </p>
                                        @endif
                                    </div>

                                    {{-- One-Tap Live Trip Progression --}}
                                    <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-200 pt-3">
                                        @if ($stage === 'dispatched')
                                            <form method="post" action="{{ route('driver.trips.status', $ride) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="dispatch_status" value="en_route">
                                                <button type="submit" class="ah-btn ah-btn-primary min-h-11 text-xs">Start trip (En route) →</button>
                                            </form>
                                        @endif

                                        @if (in_array($stage, ['dispatched', 'en_route'], true))
                                            <form method="post" action="{{ route('driver.trips.status', $ride) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="dispatch_status" value="arrived">
                                                <button type="submit" class="ah-btn ah-btn-dark min-h-11 text-xs">Arrived at pickup</button>
                                            </form>
                                        @endif

                                        <form method="post" action="{{ route('driver.trips.status', $ride) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="dispatch_status" value="completed">
                                            <button type="submit" class="ah-btn ah-btn-secondary min-h-11 text-xs">Mark completed ✓</button>
                                        </form>
                                    </div>
                                </article>
                            @empty
                                <x-ui.empty-state
                                    mark="D"
                                    title="No active rides for today"
                                    message="When dispatch assigns a ride to you for today, it will appear here with one-tap status controls."
                                />
                            @endforelse
                        </x-ui.card>

                        @if ($upcomingRides->isNotEmpty())
                            <x-ui.card eyebrow="Schedule ahead" title="Upcoming assigned rides">
                                <ul class="divide-y divide-slate-200 text-sm">
                                    @foreach ($upcomingRides as $up)
                                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0">
                                            <div>
                                                <span class="font-mono text-xs font-bold text-slate-900">{{ $up->booking_date?->format('M j') }} · {{ substr((string) $up->booking_time, 0, 5) }}</span>
                                                <span class="ml-2 font-mono text-xs text-slate-500">{{ $up->booking_code }}</span>
                                                <p class="mt-0.5 text-xs font-semibold text-slate-800">{{ $up->pickup_address }} → {{ $up->destination_address }}</p>
                                            </div>
                                            <x-ui.status-badge :status="$up->dispatch_status ?: 'dispatched'" />
                                        </li>
                                    @endforeach
                                </ul>
                            </x-ui.card>
                        @endif
                    </div>

                    {{-- Right: Assigned Vehicle & Compliance Vault --}}
                    <aside class="space-y-6">
                        <x-ui.card eyebrow="Your vehicle" title="Assigned fleet unit">
                            @if ($assignedVehicle)
                                <dl class="space-y-3 text-sm">
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                        <dt class="text-xs text-slate-500">Vehicle</dt>
                                        <dd class="font-semibold text-slate-900">{{ $assignedVehicle->name }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                        <dt class="text-xs text-slate-500">Registration</dt>
                                        <dd class="font-mono font-bold text-slate-900">{{ $assignedVehicle->registration_number }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                        <dt class="text-xs text-slate-500">Class &amp; shift</dt>
                                        <dd class="text-xs font-medium text-slate-800">{{ $assignedVehicle->vehicleType?->name }} · {{ $driver->activeAssignment?->shift_window }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between">
                                        <dt class="text-xs text-slate-500">Winter kit</dt>
                                        <dd class="text-xs font-medium text-slate-800">{{ $assignedVehicle->winter_tires ?: 'Studded winter tires' }}</dd>
                                    </div>
                                </dl>
                            @else
                                <p class="text-sm text-slate-600">No vehicle is currently paired with your shift. Contact dispatch for unit assignment.</p>
                            @endif
                        </x-ui.card>

                        <x-ui.card eyebrow="Compliance" title="Permits & certificates">
                            @if ($documents->isEmpty())
                                <p class="text-sm text-slate-600">No compliance documents uploaded yet.</p>
                            @else
                                <ul class="divide-y divide-slate-200 text-xs">
                                    @foreach ($documents as $doc)
                                        <li class="flex items-center justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                                            <div>
                                                <strong class="block text-slate-900">{{ $doc->document_type }}</strong>
                                                <span class="text-slate-500">Expires {{ $doc->expires_at?->format('M j, Y') }}</span>
                                            </div>
                                            <x-ui.status-badge :status="$doc->effective_status" :dot="false" />
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </x-ui.card>
                    </aside>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
