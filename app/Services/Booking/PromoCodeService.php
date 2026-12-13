<?php

namespace App\Services\Booking;

use App\Models\PromoCode;

class PromoCodeService
{
    /**
     * Validate a promo code against a fare subtotal and compute the discount amount.
     *
     * @return array{valid: bool, message: string, promo: PromoCode|null, discount_amount: float, final_total: float}
     */
    public function evaluate(string $rawCode, float $subtotal): array
    {
        $code = strtoupper(trim($rawCode));
        $subtotal = max(0.0, round($subtotal, 2));

        if ($code === '') {
            return [
                'valid' => false,
                'message' => 'Enter a promo code to apply a discount.',
                'promo' => null,
                'discount_amount' => 0.0,
                'final_total' => $subtotal,
            ];
        }

        $promo = PromoCode::query()->where('code', $code)->first();

        if (! $promo || ! $promo->is_active) {
            return $this->invalid('Promo code is not recognized or is no longer active.', $subtotal);
        }

        $now = now();
        if ($promo->starts_at && $now->lt($promo->starts_at)) {
            return $this->invalid('This promo code is not active yet.', $subtotal);
        }

        if ($promo->expires_at && $now->gt($promo->expires_at)) {
            return $this->invalid('This promo code has expired.', $subtotal);
        }

        if ($promo->usage_limit !== null && $promo->used_count >= $promo->usage_limit) {
            return $this->invalid('This promo code has reached its redemption limit.', $subtotal);
        }

        if ((float) $promo->min_fare > 0 && $subtotal < (float) $promo->min_fare) {
            return $this->invalid(
                'Minimum fare of €'.number_format((float) $promo->min_fare, 2).' is required for this promo code.',
                $subtotal
            );
        }

        $rawDiscount = $promo->discount_type === PromoCode::TYPE_PERCENTAGE
            ? $subtotal * ((float) $promo->discount_value / 100)
            : (float) $promo->discount_value;

        if ($promo->max_discount !== null) {
            $rawDiscount = min($rawDiscount, (float) $promo->max_discount);
        }

        $discount = round(min($subtotal, max(0.0, $rawDiscount)), 2);
        $finalTotal = round(max(0.0, $subtotal - $discount), 2);

        return [
            'valid' => true,
            'message' => "{$promo->code} applied ({$promo->summary_label}) — you save €".number_format($discount, 2).'.',
            'promo' => $promo,
            'discount_amount' => $discount,
            'final_total' => $finalTotal,
        ];
    }

    public function redeem(PromoCode $promo): void
    {
        $promo->increment('used_count');
    }

    /**
     * @return array{valid: bool, message: string, promo: null, discount_amount: float, final_total: float}
     */
    private function invalid(string $message, float $subtotal): array
    {
        return [
            'valid' => false,
            'message' => $message,
            'promo' => null,
            'discount_amount' => 0.0,
            'final_total' => $subtotal,
        ];
    }
}
