<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Edit driver</h2>
    </x-slot>

    <div class="ah-page">
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Driver roster"
                :title="'Edit ' . $driver['name']"
                subtitle="Update contact information, license expiry, vehicle pairing, or shift availability."
                :breadcrumbs="[
                    ['label' => 'Admin', 'url' => route('admin.dashboard')],
                    ['label' => 'Drivers', 'url' => route('admin.drivers.index')],
                    ['label' => $driver['name'], 'url' => route('admin.drivers.show', $driver['id'])],
                    ['label' => 'Edit'],
                ]"
            />

            @if ($errors->any())
                <x-ui.alert tone="danger">{{ $errors->first() }}</x-ui.alert>
            @endif

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(260px,0.75fr)]">
                <x-ui.card title="Profile information">
                    <form method="post" action="{{ route('admin.drivers.update', $driver['id']) }}" class="space-y-6">
                        @csrf
                        @method('PATCH')
                        @include('admin.drivers._form')

                        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5">
                            <a class="ah-btn ah-btn-secondary" href="{{ route('admin.drivers.show', $driver['id']) }}">Cancel</a>
                            <button class="ah-btn ah-btn-primary" type="submit">Update driver</button>
                        </div>
                    </form>
                </x-ui.card>

                <x-ui.card eyebrow="Compliance snapshot" title="Document status">
                    <div class="space-y-3">
                        @foreach ($driver['documents'] as $doc)
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5 text-sm last:border-0">
                                <div>
                                    <strong class="block text-slate-900">{{ $doc['type'] }}</strong>
                                    <span class="text-xs text-slate-500">Expires {{ $doc['expires_at'] }}</span>
                                </div>
                                <x-ui.status-badge :status="$doc['status']" :dot="false" />
                            </div>
                        @endforeach
                    </div>
                    <a class="mt-4 inline-block text-sm font-semibold text-slate-900 underline decoration-yellow-500 underline-offset-4" href="{{ route('admin.drivers.show', $driver['id']) }}">
                        Manage documents on profile →
                    </a>
                </x-ui.card>
            </div>
        </div>
    </div>
</x-app-layout>
