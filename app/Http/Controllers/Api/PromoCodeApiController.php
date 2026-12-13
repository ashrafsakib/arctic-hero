<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Booking\PromoCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PromoCodeApiController extends Controller
{
    public function validateCode(Request $request, PromoCodeService $promoService): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40'],
            'subtotal' => ['required', 'numeric', 'min:0'],
        ]);

        $result = $promoService->evaluate($data['code'], (float) $data['subtotal']);

        if (! $result['valid']) {
            return response()->json([
                'valid' => false,
                'message' => $result['message'],
                'discount_amount' => 0.0,
                'final_total' => $result['final_total'],
            ], 422);
        }

        return response()->json([
            'valid' => true,
            'code' => $result['promo']->code,
            'title' => $result['promo']->title,
            'summary' => $result['promo']->summary_label,
            'message' => $result['message'],
            'discount_amount' => $result['discount_amount'],
            'final_total' => $result['final_total'],
        ]);
    }
}
