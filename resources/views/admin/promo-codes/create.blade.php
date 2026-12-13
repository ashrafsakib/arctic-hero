<x-app-layout>
    <x-slot name="header"><h2 class="text-xl font-semibold leading-tight text-gray-800">Create promo code</h2></x-slot>

    <div class="ah-page">
        <div class="ah-container ah-stack max-w-3xl">
            <x-ui.page-header
                eyebrow="Promotions"
                title="Create promo code"
                :breadcrumbs="[
                    ['label' => 'Admin', 'url' => route('admin.dashboard')],
                    ['label' => 'Promo codes', 'url' => route('admin.promo-codes.index')],
                    ['label' => 'Create'],
                ]"
            />

            @if ($errors->any())
                <x-ui.alert tone="danger">{{ $errors->first() }}</x-ui.alert>
            @endif

            <x-ui.card title="Voucher rules">
                <form method="post" action="{{ route('admin.promo-codes.store') }}" class="space-y-6">
                    @csrf
                    @include('admin.promo-codes._form')
                    <div class="flex justify-end gap-3 border-t border-slate-200 pt-4">
                        <a class="ah-btn ah-btn-secondary" href="{{ route('admin.promo-codes.index') }}">Cancel</a>
                        <button type="submit" class="ah-btn ah-btn-primary">Save promo code</button>
                    </div>
                </form>
            </x-ui.card>
        </div>
    </div>
</x-app-layout>
