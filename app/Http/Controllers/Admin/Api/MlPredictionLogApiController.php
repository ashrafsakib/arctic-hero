<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\RouteRiskPrediction;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MlPredictionLogApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $limit = min(100, max(1, (int) $request->integer('limit', 25)));
        $source = $request->query('source');

        $query = RouteRiskPrediction::query()
            ->when(in_array($source, ['api', 'fallback'], true), fn ($q) => $q->where('source', $source));

        $logs = (clone $query)
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (RouteRiskPrediction $log): array => [
                'id' => $log->id,
                'booking_id' => $log->booking_id,
                'corridor' => trim(($log->origin_name ?: 'Origin').' → '.($log->destination_name ?: 'Destination')),
                'time_window' => $log->time_window,
                'preference' => $log->preference,
                'source' => $log->source,
                'model_version' => $log->model_version,
                'recommended_route_id' => $log->recommended_route_id,
                'recommended_risk_score' => $log->recommended_risk_score,
                'routes_count' => $log->routes_count,
                'latency_ms' => $log->latency_ms,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->values();

        $total = RouteRiskPrediction::count();
        $apiCount = RouteRiskPrediction::where('source', 'api')->count();
        $avgLatency = (int) round((float) RouteRiskPrediction::avg('latency_ms'));
        $avgRisk = (int) round((float) RouteRiskPrediction::avg('recommended_risk_score'));

        return ApiResponse::ok($logs, [
            'summary' => [
                'total_predictions' => $total,
                'external_api_count' => $apiCount,
                'fallback_count' => $total - $apiCount,
                'avg_latency_ms' => $avgLatency,
                'avg_recommended_risk' => $avgRisk,
            ],
        ]);
    }
}
