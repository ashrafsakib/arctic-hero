<div class="grid gap-5 sm:grid-cols-2">
    <label class="text-sm font-medium text-slate-700">
        Promo code <span class="text-red-700">*</span>
        <input class="mt-1 block min-h-11 w-full border-slate-300 font-mono text-sm uppercase focus:border-yellow-600 focus:ring-yellow-500" type="text" name="code" value="{{ old('code', $promoCode->code) }}" required maxlength="40" placeholder="OULU15">
    </label>

    <label class="text-sm font-medium text-slate-700">
        Campaign title <span class="text-red-700">*</span>
        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="text" name="title" value="{{ old('title', $promoCode->title) }}" required maxlength="255" placeholder="Winter Tourist 15% Off">
    </label>

    <label class="text-sm font-medium text-slate-700">
        Discount type <span class="text-red-700">*</span>
        <select class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" name="discount_type" required>
            <option value="percentage" @selected(old('discount_type', $promoCode->discount_type) === 'percentage')>Percentage (%)</option>
            <option value="fixed" @selected(old('discount_type', $promoCode->discount_type) === 'fixed')>Fixed amount (€)</option>
        </select>
    </label>

    <label class="text-sm font-medium text-slate-700">
        Discount value <span class="text-red-700">*</span>
        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="number" step="0.01" min="0.01" name="discount_value" value="{{ old('discount_value', $promoCode->discount_value) }}" required>
    </label>

    <label class="text-sm font-medium text-slate-700">
        Minimum fare (€)
        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="number" step="0.01" min="0" name="min_fare" value="{{ old('min_fare', $promoCode->min_fare) }}">
    </label>

    <label class="text-sm font-medium text-slate-700">
        Max discount cap (€)
        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="number" step="0.01" min="0.01" name="max_discount" value="{{ old('max_discount', $promoCode->max_discount) }}" placeholder="Optional">
    </label>

    <label class="text-sm font-medium text-slate-700">
        Redemption limit
        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="number" min="1" name="usage_limit" value="{{ old('usage_limit', $promoCode->usage_limit) }}" placeholder="Unlimited">
    </label>

    <label class="text-sm font-medium text-slate-700">
        Expiry date
        <input class="mt-1 block min-h-11 w-full border-slate-300 text-sm focus:border-yellow-600 focus:ring-yellow-500" type="date" name="expires_at" value="{{ old('expires_at', $promoCode->expires_at?->format('Y-m-d')) }}">
    </label>

    <label class="flex items-center gap-2.5 sm:col-span-2 text-sm font-medium text-slate-800">
        <input type="checkbox" class="border-slate-400 text-slate-900 focus:ring-yellow-500" name="is_active" value="1" @checked(old('is_active', $promoCode->is_active))>
        <span>Active and redeemable on booking checkout</span>
    </label>
</div>
