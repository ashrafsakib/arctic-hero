<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">Promo codes &amp; vouchers</h2>
            <a class="ah-btn ah-btn-primary" href="{{ route('admin.promo-codes.create') }}">Create promo code +</a>
        </div>
    </x-slot>

    <div class="ah-page">
        <div class="ah-container ah-stack">
            <x-ui.page-header
                eyebrow="Promotions & tourist offers"
                title="Promo codes"
                subtitle="Create percentage or fixed-EUR voucher codes for Oulu tourists, hotel partners, and airport transfers."
            >
                <x-slot:actions>
                    <a class="ah-btn ah-btn-primary" href="{{ route('admin.promo-codes.create') }}">Create promo code +</a>
                </x-slot:actions>
            </x-ui.page-header>

            @if (session('success'))
                <x-ui.alert tone="success" :dismissible="true">{{ session('success') }}</x-ui.alert>
            @endif

            <div class="ah-kpi-grid ah-kpi-cols-3">
                <x-ui.kpi-card label="Total promo codes" :value="$promoCodes->total()" />
                <x-ui.kpi-card label="Active codes" :value="$activeCount" tone="success" />
                <x-ui.kpi-card label="Total redemptions" :value="$totalRedemptions" tone="info" />
            </div>

            <x-ui.data-table caption="Configured promo codes and redemption counts" label="Promo codes table" minWidth="760px">
                <x-slot:head>
                    <tr>
                        <th scope="col">Code &amp; campaign</th>
                        <th scope="col">Discount</th>
                        <th scope="col">Min fare</th>
                        <th scope="col">Usage</th>
                        <th scope="col">Validity</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-right">Actions</th>
                    </tr>
                </x-slot:head>

                @forelse ($promoCodes as $promo)
                    <tr>
                        <td>
                            <strong class="font-mono text-sm text-slate-900">{{ $promo->code }}</strong>
                            <span class="mt-0.5 block text-xs text-slate-600">{{ $promo->title }}</span>
                        </td>
                        <td class="font-semibold text-slate-900">
                            {{ $promo->summary_label }}
                            @if ($promo->max_discount)
                                <span class="block text-xs font-normal text-slate-500">Cap €{{ number_format((float) $promo->max_discount, 2) }}</span>
                            @endif
                        </td>
                        <td class="font-mono text-xs text-slate-700">€{{ number_format((float) $promo->min_fare, 2) }}</td>
                        <td class="font-mono text-xs text-slate-800">{{ $promo->used_count }} / {{ $promo->usage_limit ?: '∞' }}</td>
                        <td class="text-xs text-slate-600">
                            {{ $promo->expires_at ? 'Until ' . $promo->expires_at->format('M j, Y') : 'No expiry' }}
                        </td>
                        <td>
                            <x-ui.status-badge :status="$promo->is_active ? 'active' : 'inactive'" />
                        </td>
                        <td class="text-right">
                            <div class="flex justify-end gap-3 text-xs font-semibold">
                                <a class="text-slate-900 underline decoration-yellow-600 underline-offset-4" href="{{ route('admin.promo-codes.edit', $promo) }}">Edit</a>
                                <form method="post" action="{{ route('admin.promo-codes.destroy', $promo) }}" onsubmit="return confirm('Delete promo code {{ $promo->code }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-700 underline underline-offset-4">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">
                            <x-ui.empty-state mark="%" title="No promo codes yet" message="Create a voucher like OULU15 or AIRPORT10 to reward tourists and hotel partners.">
                                <x-slot:actions>
                                    <a class="ah-btn ah-btn-primary" href="{{ route('admin.promo-codes.create') }}">Create first promo code</a>
                                </x-slot:actions>
                            </x-ui.empty-state>
                        </td>
                    </tr>
                @endforelse
            </x-ui.data-table>
        </div>
    </div>
</x-app-layout>
