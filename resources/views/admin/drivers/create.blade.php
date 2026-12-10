<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">Add driver</h2>
    </x-slot>

    <div class="ah-page">
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Driver onboarding"
                title="Add a driver"
                subtitle="Create a new Oulu driver profile and register their license details before uploading compliance documents."
                :breadcrumbs="[
                    ['label' => 'Admin', 'url' => route('admin.dashboard')],
                    ['label' => 'Drivers', 'url' => route('admin.drivers.index')],
                    ['label' => 'Add driver'],
                ]"
            />

            @if ($errors->any())
                <x-ui.alert tone="danger">{{ $errors->first() }}</x-ui.alert>
            @endif

            <div class="grid gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(260px,0.75fr)]">
                <x-ui.card title="Driver details" subtitle="Fields marked with * are required for dispatch eligibility.">
                    <form method="post" action="{{ route('admin.drivers.store') }}" class="space-y-6">
                        @csrf
                        @include('admin.drivers._form')

                        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5">
                            <a class="ah-btn ah-btn-secondary" href="{{ route('admin.drivers.index') }}">Cancel</a>
                            <button class="ah-btn ah-btn-primary" type="submit">Save driver profile</button>
                        </div>
                    </form>
                </x-ui.card>

                <x-ui.card eyebrow="Compliance checklist" title="Required documents">
                    <p class="text-sm text-slate-600">After creating the profile, upload and verify these documents on the driver's profile page:</p>
                    <ul class="mt-4 space-y-3 text-sm text-slate-800">
                        <li class="flex items-start gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 bg-yellow-500"></span><span><strong>Taxi Driver Permit</strong> — valid Traficom registration</span></li>
                        <li class="flex items-start gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 bg-yellow-500"></span><span><strong>Winter Driving Certificate</strong> — arctic road readiness</span></li>
                        <li class="flex items-start gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 bg-yellow-500"></span><span><strong>Medical Clearance</strong> — up-to-date health fitness certificate</span></li>
                        <li class="flex items-start gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 bg-yellow-500"></span><span><strong>Background Check</strong> — tourist transport clearance</span></li>
                    </ul>
                </x-ui.card>
            </div>
        </div>
    </div>
</x-app-layout>
