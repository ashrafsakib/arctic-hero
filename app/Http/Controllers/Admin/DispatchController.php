<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Driver;
use App\Services\Dispatch\DispatchSchedulingService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DispatchController extends Controller
{
    public function __construct(private readonly DispatchSchedulingService $dispatchService)
    {
    }

    public function index(): View
    {
        $today = Carbon::today();

        $liveBookings = Booking::query()
            ->with(['customer', 'vehicleType', 'driver', 'vehicle'])
            ->whereDate('booking_date', '>=', $today->copy()->subDays(3))
            ->whereDate('booking_date', '<=', $today->copy()->addDays(14))
            ->orderBy('booking_date')
            ->orderBy('booking_time')
            ->limit(60)
            ->get();

        $bookings = $liveBookings->isNotEmpty()
            ? $liveBookings->map(fn (Booking $b): array => $this->dispatchService->serializeDispatchBooking($b))
            : $this->emptyDbPreviewBookings($today);

        $liveDrivers = Driver::query()
            ->with(['documents', 'activeAssignment.vehicle.vehicleType'])
            ->orderBy('name')
            ->get();

        $drivers = $liveDrivers->isNotEmpty()
            ? $liveDrivers->map(fn (Driver $d): array => $this->dispatchService->serializeDispatchDriver($d))
            : $this->emptyDbPreviewDrivers();

        return view('admin.dispatch.index', [
            'initialDate' => $today->format('Y-m-d'),
            'bookings' => $bookings->values(),
            'drivers' => $drivers->values(),
        ]);
    }

    private function emptyDbPreviewBookings(Carbon $today): Collection
    {
        $d0 = $today->format('Y-m-d');
        $d1 = $today->copy()->addDay()->format('Y-m-d');

        return collect([
            [
                'id' => 1043,
                'booking_code' => 'AH-2026-1043',
                'customer_name' => 'Aino Korhonen',
                'customer_phone' => '+358 50 321 7781',
                'booking_date' => $d0,
                'booking_time' => '13:00',
                'duration_min' => 25,
                'pickup_address' => 'Oulu Market Square (Kauppatori)',
                'destination_address' => 'Oulu Airport (OUL)',
                'passengers' => 2,
                'luggage_count' => 2,
                'vehicle_type' => 'Standard Taxi',
                'total_fare' => 39.50,
                'dispatch_status' => 'unassigned',
                'driver_id' => null,
                'driver_name' => null,
                'vehicle_id' => null,
                'vehicle_name' => null,
                'risk_score' => 18,
                'priority' => 'normal',
                'notes' => 'Sample preview booking until live bookings are created.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1047,
                'booking_code' => 'AH-2026-1047',
                'customer_name' => 'Claire O’Connor',
                'customer_phone' => '+353 87 221 9045',
                'booking_date' => $d1,
                'booking_time' => '14:15',
                'duration_min' => 40,
                'pickup_address' => 'Oulu Airport (OUL)',
                'destination_address' => 'Nallikari Holiday Village',
                'passengers' => 5,
                'luggage_count' => 6,
                'vehicle_type' => 'Group Van',
                'total_fare' => 56.00,
                'dispatch_status' => 'unassigned',
                'driver_id' => null,
                'driver_name' => null,
                'vehicle_id' => null,
                'vehicle_name' => null,
                'risk_score' => 27,
                'priority' => 'high',
                'notes' => 'Requires 8-passenger van.',
                'show_url' => route('admin.bookings.index'),
            ],
        ]);
    }

    private function emptyDbPreviewDrivers(): Collection
    {
        return collect([
            [
                'id' => 1,
                'code' => 'DRV-101',
                'name' => 'Mikko Virtanen',
                'status' => 'available',
                'compliance' => 'verified',
                'vehicle_id' => null,
                'vehicle_name' => 'Arctic Sedan 01 (ABC-123)',
                'vehicle_type' => 'Standard Taxi',
                'passenger_capacity' => 4,
                'shift_window' => '06:00–14:00',
            ],
        ]);
    }
}
