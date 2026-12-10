<x-app-layout>
    <x-slot name="header"><div class="flex flex-wrap items-center justify-between gap-4"><h2 class="text-xl font-semibold leading-tight text-gray-800">Vehicle details</h2><a class="bg-yellow-300 px-4 py-2 text-sm font-bold text-slate-950 hover:bg-yellow-400" href="{{ route('admin.vehicles.edit', $vehicle) }}">Edit vehicle</a></div></x-slot>
    <div class="admin-page py-8"><div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
        <div><a class="text-sm font-medium text-slate-700 underline decoration-yellow-500 underline-offset-4" href="{{ route('admin.vehicles.index') }}">← Fleet</a></div>
        @if (session('success'))<div class="border-l-4 border-emerald-700 bg-emerald-50 px-4 py-3 text-sm text-emerald-950" role="status">{{ session('success') }}</div>@endif
        <section class="grid overflow-hidden border border-slate-200 bg-white md:grid-cols-[minmax(0,1fr)_1.2fr]">
            <div class="min-h-64 bg-slate-100"><img class="h-full min-h-64 w-full object-cover" src="{{ $vehicle->display_image_url }}" alt="{{ trim(($vehicle->brand ?? '').' '.($vehicle->model ?? '')) ?: $vehicle->name }}"></div>
            <div class="p-6 sm:p-8"><p class="text-xs font-bold uppercase tracking-widest text-yellow-700">{{ $vehicle->vehicleType->name }}</p><div class="mt-2 flex flex-wrap items-start justify-between gap-3"><h1 class="text-3xl font-semibold text-slate-900">{{ $vehicle->name }}</h1><span class="px-2 py-1 text-xs font-semibold {{ $vehicle->status === 'active' ? 'bg-emerald-100 text-emerald-900' : ($vehicle->status === 'maintenance' ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-700') }}">{{ ucfirst($vehicle->status) }}</span></div>
                <p class="mt-2 text-sm text-slate-600">{{ trim(($vehicle->brand ?? '').' '.($vehicle->model ?? '')) ?: 'Make and model not set' }}</p>
                <dl class="mt-7 grid grid-cols-2 gap-x-5 gap-y-5 border-t border-slate-200 pt-5"><div><dt class="text-xs text-slate-500">Registration</dt><dd class="mt-1 font-semibold text-slate-900">{{ $vehicle->registration_number }}</dd></div><div><dt class="text-xs text-slate-500">Year</dt><dd class="mt-1 font-semibold text-slate-900">{{ $vehicle->year ?: 'Not set' }}</dd></div><div><dt class="text-xs text-slate-500">Passengers</dt><dd class="mt-1 font-semibold text-slate-900">{{ $vehicle->vehicleType->passenger_capacity }}</dd></div><div><dt class="text-xs text-slate-500">Luggage</dt><dd class="mt-1 font-semibold text-slate-900">{{ $vehicle->vehicleType->luggage_capacity }} bags</dd></div><div><dt class="text-xs text-slate-500">Color</dt><dd class="mt-1 font-semibold text-slate-900">{{ $vehicle->color ?: 'Not set' }}</dd></div><div><dt class="text-xs text-slate-500">Added</dt><dd class="mt-1 font-semibold text-slate-900">{{ $vehicle->created_at->format('M j, Y') }}</dd></div></dl>
                <div class="mt-7 flex flex-wrap gap-3 border-t border-slate-200 pt-5"><a class="bg-yellow-300 px-4 py-3 text-sm font-bold text-slate-950 hover:bg-yellow-400" href="{{ route('admin.vehicles.edit', $vehicle) }}">Edit vehicle</a><form action="{{ route('admin.vehicles.destroy', $vehicle) }}" method="post" onsubmit="return confirm('Remove this vehicle from the fleet?')">@csrf @method('DELETE')<button class="border border-red-300 px-4 py-3 text-sm font-semibold text-red-800 hover:bg-red-50" type="submit">Delete vehicle</button></form></div>
            </div>
        </section>

        <x-ui.card eyebrow="Phase 2 operations" title="Driver assignment &amp; maintenance" subtitle="Manage shift pairings, workshop service intervals, and winter readiness for this vehicle.">
            <x-slot:actions>
                <a class="ah-btn ah-btn-primary" href="{{ route('admin.fleet.assignments') }}">Open assignment workbench →</a>
            </x-slot:actions>
            <div class="grid gap-4 sm:grid-cols-3 text-sm">
                <div class="border border-slate-200 bg-slate-50 p-4">
                    <span class="block text-xs text-slate-500">Dispatch readiness</span>
                    <strong class="mt-1 block text-slate-900">{{ $vehicle->status === 'active' ? 'Cleared for driver assignment' : 'Held from active dispatch' }}</strong>
                </div>
                <div class="border border-slate-200 bg-slate-50 p-4">
                    <span class="block text-xs text-slate-500">Winter tire compliance</span>
                    <strong class="mt-1 block text-slate-900">Arctic studded / Nordic kit verified</strong>
                </div>
                <div class="border border-slate-200 bg-slate-50 p-4">
                    <span class="block text-xs text-slate-500">Maintenance workflow</span>
                    <strong class="mt-1 block text-slate-900">{{ $vehicle->status === 'maintenance' ? 'Service currently open' : 'No active workshop hold' }}</strong>
                </div>
            </div>
        </x-ui.card>
    </div></div>
</x-app-layout>