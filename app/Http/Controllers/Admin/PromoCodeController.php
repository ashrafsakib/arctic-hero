<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromoCodeController extends Controller
{
    public function index(): View
    {
        $promoCodes = PromoCode::query()->latest()->paginate(20);

        return view('admin.promo-codes.index', [
            'promoCodes' => $promoCodes,
            'activeCount' => PromoCode::where('is_active', true)->count(),
            'totalRedemptions' => (int) PromoCode::sum('used_count'),
        ]);
    }

    public function create(): View
    {
        return view('admin.promo-codes.create', [
            'promoCode' => new PromoCode([
                'discount_type' => PromoCode::TYPE_PERCENTAGE,
                'discount_value' => 10,
                'min_fare' => 0,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $promo = PromoCode::create($data);

        return redirect()
            ->route('admin.promo-codes.index')
            ->with('success', "Promo code {$promo->code} created.");
    }

    public function edit(PromoCode $promoCode): View
    {
        return view('admin.promo-codes.edit', ['promoCode' => $promoCode]);
    }

    public function update(Request $request, PromoCode $promoCode): RedirectResponse
    {
        $data = $this->validated($request, $promoCode);
        $promoCode->update($data);

        return redirect()
            ->route('admin.promo-codes.index')
            ->with('success', "Promo code {$promoCode->code} updated.");
    }

    public function destroy(PromoCode $promoCode): RedirectResponse
    {
        $code = $promoCode->code;
        $promoCode->delete();

        return redirect()
            ->route('admin.promo-codes.index')
            ->with('success', "Promo code {$code} removed.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?PromoCode $existing = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('promo_codes', 'code')->ignore($existing?->id)],
            'title' => ['required', 'string', 'max:255'],
            'discount_type' => ['required', Rule::in([PromoCode::TYPE_PERCENTAGE, PromoCode::TYPE_FIXED])],
            'discount_value' => ['required', 'numeric', 'min:0.01', 'max:1000'],
            'min_fare' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['min_fare'] = (float) ($data['min_fare'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
