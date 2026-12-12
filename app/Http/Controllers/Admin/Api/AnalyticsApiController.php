<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AnalyticsAggregationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AnalyticsApiController extends Controller
{
    public function __construct(private readonly AnalyticsAggregationService $analyticsService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $params = $request->validate([
            'range' => ['nullable', Rule::in(['7d', '30d', '90d'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $payload = $this->analyticsService->aggregate(
            $params['range'] ?? '30d',
            $params['date_from'] ?? null,
            $params['date_to'] ?? null
        );

        return response()->json($payload);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $params = $request->validate([
            'range' => ['nullable', Rule::in(['7d', '30d', '90d'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $range = $params['range'] ?? '30d';
        $data = $this->analyticsService->aggregate(
            $range,
            $params['date_from'] ?? null,
            $params['date_to'] ?? null
        );

        $fileName = "arctic-hero-analytics-{$range}.csv";

        return response()->streamDownload(function () use ($data): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, ['Period', 'Bookings', 'Completed', 'Revenue (EUR)', 'Avg ML Risk Score']);
            foreach ($data['daily_series'] as $row) {
                fputcsv($handle, [
                    $row['date'],
                    $row['bookings'],
                    $row['completed'],
                    number_format((float) $row['revenue'], 2, '.', ''),
                    $row['avg_risk'],
                ]);
            }
            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
