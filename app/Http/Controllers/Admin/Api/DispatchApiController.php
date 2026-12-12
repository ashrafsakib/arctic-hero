<?php

namespace App\Http\Controllers\Admin\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Driver;
use App\Services\Dispatch\DispatchSchedulingService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DispatchApiController extends Controller
{
    public function __construct(private readonly DispatchSchedulingService $dispatchService)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'dispatch_status' => ['nullable', Rule::in(DispatchSchedulingService::STATUSES)],
            'driver_id' => ['nullable', 'integer', 'exists:drivers,id'],
        ]);

        $bookings = Booking::query()
            ->with(['customer', 'vehicleType', 'driver', 'vehicle'])
            ->when($filters['date_from'] ?? null, fn ($q, string $from) => $q->whereDate('booking_date', '>=', $from))
            ->when($filters['date_to'] ?? null, fn ($q, string $to) => $q->whereDate('booking_date', '<=', $to))
            ->when($filters['dispatch_status'] ?? null, fn ($q, string $st) => $q->where('dispatch_status', $st))
            ->when($filters['driver_id'] ?? null, fn ($q, int $drvId) => $q->where('driver_id', $drvId))
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->get()
            ->map(fn (Booking $booking): array => $this->dispatchService->serializeDispatchBooking($booking))
            ->values();

        return ApiResponse::ok($bookings, ['count' => $bookings->count()]);
    }

    public function update(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate([
            'driver_id' => ['nullable', 'integer', 'exists:drivers,id'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
            'dispatch_status' => ['required', Rule::in(DispatchSchedulingService::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'override_conflict' => ['nullable', 'boolean'],
        ]);

        $driverId = array_key_exists('driver_id', $data)
            ? ($data['driver_id'] ? (int) $data['driver_id'] : null)
            : $booking->driver_id;

        $updated = $this->dispatchService->dispatchBooking(
            $booking,
            $driverId,
            $data['dispatch_status'],
            $data['notes'] ?? null,
            isset($data['vehicle_id']) ? (int) $data['vehicle_id'] : null,
            (bool) ($data['override_conflict'] ?? false),
            $request->user()
        );

        return ApiResponse::ok($this->dispatchService->serializeDispatchBooking($updated));
    }

    public function checkConflicts(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate([
            'driver_id' => ['required', 'integer', 'exists:drivers,id'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,id'],
        ]);

        $driver = Driver::query()->findOrFail($data['driver_id']);
        $result = $this->dispatchService->evaluateConflicts(
            $booking,
            $driver,
            isset($data['vehicle_id']) ? (int) $data['vehicle_id'] : null
        );

        return ApiResponse::ok($result);
    }
}
