<?php

namespace App\Services\Analytics;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\RouteRiskPrediction;
use App\Models\Vehicle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AnalyticsAggregationService
{
    /**
     * Aggregate live operational, revenue, fleet, driver, and ML risk metrics for the chosen range.
     *
     * @return array<string, mixed>
     */
    public function aggregate(string $range = '30d', ?string $dateFrom = null, ?string $dateTo = null): array
    {
        [$start, $end, $label] = $this->resolveWindow($range, $dateFrom, $dateTo);
        $daysSpan = max(1, (int) $start->diffInDays($end) + 1);
        $prevStart = $start->copy()->subDays($daysSpan);
        $prevEnd = $start->copy()->subDay();

        $bookings = Booking::query()
            ->with(['vehicleType', 'driver.activeAssignment.vehicle'])
            ->whereDate('booking_date', '>=', $start->toDateString())
            ->whereDate('booking_date', '<=', $end->toDateString())
            ->orderBy('booking_date')
            ->get();

        $prevBookings = Booking::query()
            ->whereDate('booking_date', '>=', $prevStart->toDateString())
            ->whereDate('booking_date', '<=', $prevEnd->toDateString())
            ->get();

        $predictions = RouteRiskPrediction::query()
            ->whereBetween('created_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->get();

        $completedBookings = $bookings->where('status', Booking::COMPLETED);
        $prevCompleted = $prevBookings->where('status', Booking::COMPLETED);

        $revenue = round((float) $completedBookings->sum('total_fare'), 2);
        $prevRevenue = round((float) $prevCompleted->sum('total_fare'), 2);
        $totalBookings = $bookings->count();
        $prevTotalBookings = $prevBookings->count();
        $completedCount = $completedBookings->count();
        $completionRate = $totalBookings > 0 ? round(($completedCount / $totalBookings) * 100, 1) : 0.0;
        $avgFare = $completedCount > 0 ? round($revenue / $completedCount, 2) : ($totalBookings > 0 ? round((float) $bookings->avg('total_fare'), 2) : 0.0);
        $prevAvgFare = $prevCompleted->count() > 0 ? round($prevRevenue / $prevCompleted->count(), 2) : 0.0;

        $totalVehicles = Vehicle::count();
        $activeVehicles = Vehicle::where('status', 'active')->count();
        $assignedVehicles = Vehicle::where('status', 'active')->whereHas('activeAssignment')->count();
        $utilizationPct = $activeVehicles > 0 ? (int) round(($assignedVehicles / $activeVehicles) * 100) : 0;

        $riskScores = $this->collectRiskScores($bookings, $predictions);
        $avgRiskScore = $riskScores->isNotEmpty() ? (int) round((float) $riskScores->avg()) : 0;

        return [
            'range' => $range,
            'label' => $label,
            'date_from' => $start->toDateString(),
            'date_to' => $end->toDateString(),
            'kpis' => [
                'revenue' => $revenue,
                'revenue_delta' => $this->formatDelta($revenue, $prevRevenue),
                'bookings' => $totalBookings,
                'bookings_delta' => $this->formatDelta($totalBookings, $prevTotalBookings),
                'completion_rate' => $completionRate,
                'avg_fare' => $avgFare,
                'avg_fare_delta' => $this->formatDelta($avgFare, $prevAvgFare),
                'utilization_pct' => $utilizationPct,
                'avg_risk_score' => $avgRiskScore,
                'active_fleet' => $activeVehicles,
                'total_fleet' => $totalVehicles,
            ],
            'daily_series' => $this->buildDailySeries($bookings, $start, $end),
            'status_mix' => $this->buildStatusMix($bookings),
            'vehicle_classes' => $this->buildVehicleClassBreakdown($bookings),
            'risk_distribution' => $this->buildRiskDistribution($riskScores),
            'top_corridors' => $this->buildTopCorridors($bookings),
            'drivers' => $this->buildDriverLeaderboard($bookings),
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon, 2: string}
     */
    private function resolveWindow(string $range, ?string $dateFrom, ?string $dateTo): array
    {
        if ($dateFrom && $dateTo) {
            $start = Carbon::parse($dateFrom)->startOfDay();
            $end = Carbon::parse($dateTo)->endOfDay();

            return [$start, $end, "{$start->format('M j')} – {$end->format('M j, Y')}"];
        }

        $end = Carbon::today();
        return match ($range) {
            '7d' => [$end->copy()->subDays(6), $end, 'Last 7 days'],
            '90d' => [$end->copy()->subDays(89), $end, 'Last 90 days'],
            default => [$end->copy()->subDays(29), $end, 'Last 30 days'],
        };
    }

    private function formatDelta(float $current, float $previous): string
    {
        if ($previous <= 0.0) {
            return $current > 0.0 ? '+100.0%' : '0.0%';
        }

        $pct = round((($current - $previous) / $previous) * 100, 1);

        return ($pct >= 0 ? '+' : '').number_format($pct, 1).'%';
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @param  Collection<int, RouteRiskPrediction>  $predictions
     * @return Collection<int, int>
     */
    private function collectRiskScores(Collection $bookings, Collection $predictions): Collection
    {
        if ($predictions->isNotEmpty()) {
            return $predictions->pluck('recommended_risk_score')->map(fn ($v): int => (int) $v);
        }

        return $bookings
            ->pluck('estimated_risk_score')
            ->filter(fn ($v): bool => $v !== null)
            ->map(fn ($v): int => (int) $v)
            ->values();
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    private function buildDailySeries(Collection $bookings, Carbon $start, Carbon $end): array
    {
        $grouped = $bookings->groupBy(fn (Booking $b): string => $b->booking_date?->toDateString() ?? '');
        $daysSpan = max(1, (int) $start->diffInDays($end) + 1);
        $bucketSize = $daysSpan > 35 ? 10 : ($daysSpan > 12 ? 4 : 1);

        $series = [];
        $cursor = $start->copy();
        while ($cursor->lte($end)) {
            $bucketEnd = $cursor->copy()->addDays($bucketSize - 1);
            if ($bucketEnd->gt($end)) {
                $bucketEnd = $end->copy();
            }

            $bucketItems = collect();
            $day = $cursor->copy();
            while ($day->lte($bucketEnd)) {
                $key = $day->toDateString();
                if ($grouped->has($key)) {
                    $bucketItems = $bucketItems->concat($grouped->get($key));
                }
                $day->addDay();
            }

            $completed = $bucketItems->where('status', Booking::COMPLETED);
            $riskVals = $bucketItems->pluck('estimated_risk_score')->filter(fn ($v) => $v !== null);

            $series[] = [
                'date' => $cursor->format('M d'),
                'bookings' => $bucketItems->count(),
                'revenue' => round((float) $completed->sum('total_fare'), 2),
                'completed' => $completed->count(),
                'avg_risk' => $riskVals->isNotEmpty() ? (int) round((float) $riskVals->avg()) : 0,
            ];

            $cursor->addDays($bucketSize);
        }

        return $series;
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    private function buildStatusMix(Collection $bookings): array
    {
        return [
            ['label' => 'Completed', 'count' => $bookings->where('status', Booking::COMPLETED)->count(), 'color' => '#16a34a'],
            ['label' => 'Confirmed / Dispatched', 'count' => $bookings->whereIn('status', [Booking::CONFIRMED, Booking::CONTACTED])->count(), 'color' => '#0284c7'],
            ['label' => 'Pending', 'count' => $bookings->whereIn('status', [Booking::PENDING, Booking::CANCELLATION_REQUESTED])->count(), 'color' => '#d97706'],
            ['label' => 'Cancelled', 'count' => $bookings->whereIn('status', [Booking::CANCELLED, Booking::REJECTED])->count(), 'color' => '#dc2626'],
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    private function buildVehicleClassBreakdown(Collection $bookings): array
    {
        $totalRev = max(0.01, (float) $bookings->sum('total_fare'));

        return $bookings
            ->groupBy(fn (Booking $b): string => $b->vehicleType?->name ?? 'Standard Taxi')
            ->map(function (Collection $group, string $name) use ($totalRev): array {
                $rev = round((float) $group->sum('total_fare'), 2);

                return [
                    'name' => $name,
                    'trips' => $group->count(),
                    'revenue' => $rev,
                    'share_pct' => (int) round(($rev / $totalRev) * 100),
                ];
            })
            ->sortByDesc('revenue')
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, int>  $scores
     * @return array<int, array<string, mixed>>
     */
    private function buildRiskDistribution(Collection $scores): array
    {
        $total = max(1, $scores->count());
        $buckets = [
            'low' => ['label' => 'Low risk (0–24)', 'count' => $scores->filter(fn (int $s) => $s < 25)->count()],
            'moderate' => ['label' => 'Moderate (25–49)', 'count' => $scores->filter(fn (int $s) => $s >= 25 && $s < 50)->count()],
            'elevated' => ['label' => 'Elevated (50–74)', 'count' => $scores->filter(fn (int $s) => $s >= 50 && $s < 75)->count()],
            'high' => ['label' => 'High risk (75+)', 'count' => $scores->filter(fn (int $s) => $s >= 75)->count()],
        ];

        $result = [];
        foreach ($buckets as $tier => $info) {
            $result[] = [
                'tier' => $tier,
                'label' => $info['label'],
                'trips' => $info['count'],
                'pct' => $scores->isNotEmpty() ? (int) round(($info['count'] / $total) * 100) : 0,
            ];
        }

        return $result;
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    private function buildTopCorridors(Collection $bookings): array
    {
        return $bookings
            ->groupBy(fn (Booking $b): string => "{$b->pickup_address} ↔ {$b->destination_address}")
            ->map(function (Collection $group, string $corridor): array {
                $rev = round((float) $group->sum('total_fare'), 2);
                $trips = $group->count();
                $risks = $group->pluck('estimated_risk_score')->filter(fn ($v) => $v !== null);

                return [
                    'corridor' => $corridor,
                    'trips' => $trips,
                    'revenue' => $rev,
                    'avg_fare' => $trips > 0 ? round($rev / $trips, 2) : 0.0,
                    'avg_risk' => $risks->isNotEmpty() ? (int) round((float) $risks->avg()) : 20,
                ];
            })
            ->sortByDesc('trips')
            ->take(6)
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    private function buildDriverLeaderboard(Collection $bookings): array
    {
        $drivers = Driver::query()->with('activeAssignment.vehicle')->get();
        if ($drivers->isEmpty()) {
            return [];
        }

        $bookingsByDriver = $bookings->whereNotNull('driver_id')->groupBy('driver_id');

        return $drivers
            ->map(function (Driver $driver) use ($bookingsByDriver): array {
                $drvBookings = $bookingsByDriver->get($driver->id, collect());

                return [
                    'name' => $driver->name,
                    'code' => $driver->code,
                    'vehicle' => $driver->activeAssignment?->vehicle?->name ?? 'Unassigned',
                    'trips' => $drvBookings->count(),
                    'revenue' => round((float) $drvBookings->sum('total_fare'), 2),
                    'on_time' => (int) $driver->on_time_rate,
                    'rating' => (float) $driver->rating,
                ];
            })
            ->sortByDesc('revenue')
            ->values()
            ->all();
    }
}
