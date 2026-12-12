<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Vehicle;
use App\Services\Analytics\AnalyticsAggregationService;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsAggregationService $analyticsService)
    {
    }

    public function index(): View
    {
        $liveBookingsCount = Schema::hasTable('bookings') ? Booking::count() : 0;
        $liveVehiclesCount = Schema::hasTable('vehicles') ? Vehicle::count() : 4;

        $datasets = $liveBookingsCount > 0
            ? [
                '7d' => $this->analyticsService->aggregate('7d'),
                '30d' => $this->analyticsService->aggregate('30d'),
                '90d' => $this->analyticsService->aggregate('90d'),
            ]
            : $this->buildPeriodDatasets($liveBookingsCount, $liveVehiclesCount);

        return view('admin.analytics.index', [
            'datasets' => $datasets,
            'initialRange' => '30d',
        ]);
    }

    private function buildPeriodDatasets(int $liveBookingsCount, int $liveVehiclesCount): array
    {
        return [
            '7d' => [
                'label' => 'Last 7 days',
                'kpis' => [
                    'revenue' => 5420.50,
                    'revenue_delta' => '+14.2%',
                    'bookings' => max(128, $liveBookingsCount),
                    'bookings_delta' => '+9.4%',
                    'completion_rate' => 93.8,
                    'avg_fare' => 42.35,
                    'avg_fare_delta' => '+4.1%',
                    'utilization_pct' => 79,
                    'avg_risk_score' => 23,
                    'active_fleet' => max(4, $liveVehiclesCount),
                ],
                'daily_series' => [
                    ['date' => 'Dec 06', 'bookings' => 16, 'revenue' => 645.00, 'completed' => 15, 'avg_risk' => 21],
                    ['date' => 'Dec 07', 'bookings' => 19, 'revenue' => 790.50, 'completed' => 18, 'avg_risk' => 24],
                    ['date' => 'Dec 08', 'bookings' => 15, 'revenue' => 610.00, 'completed' => 14, 'avg_risk' => 19],
                    ['date' => 'Dec 09', 'bookings' => 21, 'revenue' => 912.00, 'completed' => 20, 'avg_risk' => 27],
                    ['date' => 'Dec 10', 'bookings' => 18, 'revenue' => 785.00, 'completed' => 17, 'avg_risk' => 25],
                    ['date' => 'Dec 11', 'bookings' => 20, 'revenue' => 848.00, 'completed' => 19, 'avg_risk' => 22],
                    ['date' => 'Dec 12', 'bookings' => 19, 'revenue' => 830.00, 'completed' => 17, 'avg_risk' => 20],
                ],
                'status_mix' => [
                    ['label' => 'Completed', 'count' => 104, 'color' => '#16a34a'],
                    ['label' => 'Confirmed / Dispatched', 'count' => 16, 'color' => '#0284c7'],
                    ['label' => 'Pending', 'count' => 5, 'color' => '#d97706'],
                    ['label' => 'Cancelled', 'count' => 3, 'color' => '#dc2626'],
                ],
                'vehicle_classes' => [
                    ['name' => 'Standard Taxi', 'trips' => 58, 'revenue' => 2080.00, 'share_pct' => 38],
                    ['name' => 'Group Van (8 pax)', 'trips' => 34, 'revenue' => 1810.50, 'share_pct' => 33],
                    ['name' => 'Executive EV', 'trips' => 24, 'revenue' => 1020.00, 'share_pct' => 19],
                    ['name' => 'Airport Shuttle', 'trips' => 12, 'revenue' => 510.00, 'share_pct' => 10],
                ],
                'risk_distribution' => [
                    ['tier' => 'low', 'label' => 'Low risk (0–24)', 'trips' => 84, 'pct' => 66],
                    ['tier' => 'moderate', 'label' => 'Moderate (25–49)', 'trips' => 31, 'pct' => 24],
                    ['tier' => 'elevated', 'label' => 'Elevated (50–74)', 'trips' => 10, 'pct' => 8],
                    ['tier' => 'high', 'label' => 'High risk (75+)', 'trips' => 3, 'pct' => 2],
                ],
                'top_corridors' => [
                    ['corridor' => 'Oulu Market Square ↔ Oulu Airport (OUL)', 'trips' => 42, 'revenue' => 1680.00, 'avg_fare' => 40.00, 'avg_risk' => 19],
                    ['corridor' => 'Oulu Airport ↔ Nallikari Holiday Village', 'trips' => 24, 'revenue' => 1248.00, 'avg_fare' => 52.00, 'avg_risk' => 28],
                    ['corridor' => 'Arctic Coast Multi-Stop Tourist Loop', 'trips' => 15, 'revenue' => 1290.00, 'avg_fare' => 86.00, 'avg_risk' => 24],
                    ['corridor' => 'Railway Station ↔ University of Oulu', 'trips' => 21, 'revenue' => 504.00, 'avg_fare' => 24.00, 'avg_risk' => 16],
                ],
                'drivers' => [
                    ['name' => 'Mikko Virtanen', 'code' => 'DRV-101', 'vehicle' => 'Arctic Sedan 01', 'trips' => 41, 'revenue' => 1690.00, 'on_time' => 98, 'rating' => 4.9],
                    ['name' => 'Sanna Korhonen', 'code' => 'DRV-102', 'vehicle' => 'Polar Van 04', 'trips' => 35, 'revenue' => 1860.50, 'on_time' => 97, 'rating' => 4.8],
                    ['name' => 'Aino Mäkinen', 'code' => 'DRV-104', 'vehicle' => 'Aurora Electric 02', 'trips' => 32, 'revenue' => 1295.00, 'on_time' => 99, 'rating' => 5.0],
                    ['name' => 'Juha Laine', 'code' => 'DRV-103', 'vehicle' => 'Paused (Renewal)', 'trips' => 12, 'revenue' => 575.00, 'on_time' => 94, 'rating' => 4.7],
                ],
            ],
            '30d' => [
                'label' => 'Last 30 days',
                'kpis' => [
                    'revenue' => 22840.00,
                    'revenue_delta' => '+18.6%',
                    'bookings' => max(518, $liveBookingsCount),
                    'bookings_delta' => '+12.1%',
                    'completion_rate' => 92.5,
                    'avg_fare' => 44.09,
                    'avg_fare_delta' => '+5.8%',
                    'utilization_pct' => 82,
                    'avg_risk_score' => 25,
                    'active_fleet' => max(4, $liveVehiclesCount),
                ],
                'daily_series' => [
                    ['date' => 'Nov 15', 'bookings' => 38, 'revenue' => 1610.00, 'completed' => 35, 'avg_risk' => 22],
                    ['date' => 'Nov 19', 'bookings' => 44, 'revenue' => 1920.00, 'completed' => 41, 'avg_risk' => 26],
                    ['date' => 'Nov 23', 'bookings' => 51, 'revenue' => 2245.00, 'completed' => 47, 'avg_risk' => 29],
                    ['date' => 'Nov 27', 'bookings' => 47, 'revenue' => 2040.00, 'completed' => 44, 'avg_risk' => 24],
                    ['date' => 'Dec 01', 'bookings' => 56, 'revenue' => 2510.00, 'completed' => 52, 'avg_risk' => 27],
                    ['date' => 'Dec 04', 'bookings' => 62, 'revenue' => 2780.00, 'completed' => 58, 'avg_risk' => 25],
                    ['date' => 'Dec 07', 'bookings' => 69, 'revenue' => 3095.00, 'completed' => 64, 'avg_risk' => 23],
                    ['date' => 'Dec 10', 'bookings' => 74, 'revenue' => 3290.00, 'completed' => 69, 'avg_risk' => 24],
                    ['date' => 'Dec 12', 'bookings' => 77, 'revenue' => 3350.00, 'completed' => 71, 'avg_risk' => 22],
                ],
                'status_mix' => [
                    ['label' => 'Completed', 'count' => 442, 'color' => '#16a34a'],
                    ['label' => 'Confirmed / Dispatched', 'count' => 41, 'color' => '#0284c7'],
                    ['label' => 'Pending', 'count' => 17, 'color' => '#d97706'],
                    ['label' => 'Cancelled', 'count' => 18, 'color' => '#dc2626'],
                ],
                'vehicle_classes' => [
                    ['name' => 'Standard Taxi', 'trips' => 228, 'revenue' => 8320.00, 'share_pct' => 36],
                    ['name' => 'Group Van (8 pax)', 'trips' => 142, 'revenue' => 7810.00, 'share_pct' => 34],
                    ['name' => 'Executive EV', 'trips' => 98, 'revenue' => 4410.00, 'share_pct' => 19],
                    ['name' => 'Airport Shuttle', 'trips' => 50, 'revenue' => 2300.00, 'share_pct' => 11],
                ],
                'risk_distribution' => [
                    ['tier' => 'low', 'label' => 'Low risk (0–24)', 'trips' => 326, 'pct' => 63],
                    ['tier' => 'moderate', 'label' => 'Moderate (25–49)', 'trips' => 130, 'pct' => 25],
                    ['tier' => 'elevated', 'label' => 'Elevated (50–74)', 'trips' => 47, 'pct' => 9],
                    ['tier' => 'high', 'label' => 'High risk (75+)', 'trips' => 15, 'pct' => 3],
                ],
                'top_corridors' => [
                    ['corridor' => 'Oulu Market Square ↔ Oulu Airport (OUL)', 'trips' => 168, 'revenue' => 6720.00, 'avg_fare' => 40.00, 'avg_risk' => 19],
                    ['corridor' => 'Oulu Airport ↔ Nallikari Holiday Village', 'trips' => 96, 'revenue' => 5088.00, 'avg_fare' => 53.00, 'avg_risk' => 29],
                    ['corridor' => 'Arctic Coast Multi-Stop Tourist Loop', 'trips' => 64, 'revenue' => 5568.00, 'avg_fare' => 87.00, 'avg_risk' => 24],
                    ['corridor' => 'Railway Station ↔ University of Oulu', 'trips' => 82, 'revenue' => 1968.00, 'avg_fare' => 24.00, 'avg_risk' => 17],
                ],
                'drivers' => [
                    ['name' => 'Mikko Virtanen', 'code' => 'DRV-101', 'vehicle' => 'Arctic Sedan 01', 'trips' => 154, 'revenue' => 6540.00, 'on_time' => 98, 'rating' => 4.9],
                    ['name' => 'Sanna Korhonen', 'code' => 'DRV-102', 'vehicle' => 'Polar Van 04', 'trips' => 136, 'revenue' => 7420.00, 'on_time' => 97, 'rating' => 4.8],
                    ['name' => 'Aino Mäkinen', 'code' => 'DRV-104', 'vehicle' => 'Aurora Electric 02', 'trips' => 124, 'revenue' => 5180.00, 'on_time' => 99, 'rating' => 5.0],
                    ['name' => 'Juha Laine', 'code' => 'DRV-103', 'vehicle' => 'Paused (Renewal)', 'trips' => 68, 'revenue' => 3700.00, 'on_time' => 94, 'rating' => 4.7],
                ],
            ],
            '90d' => [
                'label' => 'Last 90 days',
                'kpis' => [
                    'revenue' => 64190.00,
                    'revenue_delta' => '+24.3%',
                    'bookings' => max(1490, $liveBookingsCount),
                    'bookings_delta' => '+19.8%',
                    'completion_rate' => 93.1,
                    'avg_fare' => 43.08,
                    'avg_fare_delta' => '+3.9%',
                    'utilization_pct' => 80,
                    'avg_risk_score' => 22,
                    'active_fleet' => max(4, $liveVehiclesCount),
                ],
                'daily_series' => [
                    ['date' => 'Sep W3', 'bookings' => 145, 'revenue' => 6120.00, 'completed' => 136, 'avg_risk' => 16],
                    ['date' => 'Oct W1', 'bookings' => 158, 'revenue' => 6690.00, 'completed' => 148, 'avg_risk' => 18],
                    ['date' => 'Oct W3', 'bookings' => 164, 'revenue' => 6980.00, 'completed' => 152, 'avg_risk' => 20],
                    ['date' => 'Nov W1', 'bookings' => 176, 'revenue' => 7540.00, 'completed' => 164, 'avg_risk' => 23],
                    ['date' => 'Nov W3', 'bookings' => 192, 'revenue' => 8320.00, 'completed' => 178, 'avg_risk' => 25],
                    ['date' => 'Dec W1', 'bookings' => 218, 'revenue' => 9680.00, 'completed' => 204, 'avg_risk' => 26],
                    ['date' => 'Dec W2', 'bookings' => 234, 'revenue' => 10460.00, 'completed' => 219, 'avg_risk' => 24],
                ],
                'status_mix' => [
                    ['label' => 'Completed', 'count' => 1335, 'color' => '#16a34a'],
                    ['label' => 'Confirmed / Dispatched', 'count' => 68, 'color' => '#0284c7'],
                    ['label' => 'Pending', 'count' => 31, 'color' => '#d97706'],
                    ['label' => 'Cancelled', 'count' => 56, 'color' => '#dc2626'],
                ],
                'vehicle_classes' => [
                    ['name' => 'Standard Taxi', 'trips' => 672, 'revenue' => 24190.00, 'share_pct' => 38],
                    ['name' => 'Group Van (8 pax)', 'trips' => 398, 'revenue' => 21490.00, 'share_pct' => 33],
                    ['name' => 'Executive EV', 'trips' => 278, 'revenue' => 12210.00, 'share_pct' => 19],
                    ['name' => 'Airport Shuttle', 'trips' => 142, 'revenue' => 6300.00, 'share_pct' => 10],
                ],
                'risk_distribution' => [
                    ['tier' => 'low', 'label' => 'Low risk (0–24)', 'trips' => 1013, 'pct' => 68],
                    ['tier' => 'moderate', 'label' => 'Moderate (25–49)', 'trips' => 328, 'pct' => 22],
                    ['tier' => 'elevated', 'label' => 'Elevated (50–74)', 'trips' => 119, 'pct' => 8],
                    ['tier' => 'high', 'label' => 'High risk (75+)', 'trips' => 30, 'pct' => 2],
                ],
                'top_corridors' => [
                    ['corridor' => 'Oulu Market Square ↔ Oulu Airport (OUL)', 'trips' => 486, 'revenue' => 19440.00, 'avg_fare' => 40.00, 'avg_risk' => 18],
                    ['corridor' => 'Oulu Airport ↔ Nallikari Holiday Village', 'trips' => 274, 'revenue' => 14522.00, 'avg_fare' => 53.00, 'avg_risk' => 26],
                    ['corridor' => 'Arctic Coast Multi-Stop Tourist Loop', 'trips' => 184, 'revenue' => 15824.00, 'avg_fare' => 86.00, 'avg_risk' => 22],
                    ['corridor' => 'Railway Station ↔ University of Oulu', 'trips' => 238, 'revenue' => 5712.00, 'avg_fare' => 24.00, 'avg_risk' => 15],
                ],
                'drivers' => [
                    ['name' => 'Mikko Virtanen', 'code' => 'DRV-101', 'vehicle' => 'Arctic Sedan 01', 'trips' => 412, 'revenue' => 17840.00, 'on_time' => 98, 'rating' => 4.9],
                    ['name' => 'Sanna Korhonen', 'code' => 'DRV-102', 'vehicle' => 'Polar Van 04', 'trips' => 378, 'revenue' => 20410.00, 'on_time' => 97, 'rating' => 4.8],
                    ['name' => 'Aino Mäkinen', 'code' => 'DRV-104', 'vehicle' => 'Aurora Electric 02', 'trips' => 342, 'revenue' => 14680.00, 'on_time' => 99, 'rating' => 5.0],
                    ['name' => 'Juha Laine', 'code' => 'DRV-103', 'vehicle' => 'Paused (Renewal)', 'trips' => 203, 'revenue' => 11260.00, 'on_time' => 94, 'rating' => 4.7],
                ],
            ],
        ];
    }
}
