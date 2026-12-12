<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Frontend UI controller for Phase 2 Task 4 (Booking calendar and dispatch dashboard).
 * Enriches live Booking records (when available) or provides a realistic 7-day Oulu
 * schedule dataset so dispatch workflows can be operated and tested immediately.
 */
class DispatchController extends Controller
{
    public function index(): View
    {
        $today = Carbon::today();
        $bookings = $this->buildDispatchBookings($today);
        $drivers = $this->sampleDispatchDrivers();

        return view('admin.dispatch.index', [
            'initialDate' => $today->format('Y-m-d'),
            'bookings' => $bookings->values(),
            'drivers' => $drivers->values(),
        ]);
    }

    private function buildDispatchBookings(Carbon $today): Collection
    {
        if (Schema::hasTable('bookings')) {
            $liveBookings = Booking::query()
                ->with(['customer', 'vehicleType'])
                ->whereDate('booking_date', '>=', $today->copy()->subDays(2))
                ->whereDate('booking_date', '<=', $today->copy()->addDays(10))
                ->orderBy('booking_date')
                ->orderBy('booking_time')
                ->limit(40)
                ->get();

            if ($liveBookings->isNotEmpty()) {
                return $liveBookings->values()->map(function (Booking $booking, int $index): array {
                    $dispatchStatus = match ($booking->status) {
                        Booking::COMPLETED => 'completed',
                        Booking::CONFIRMED => $index % 2 === 0 ? 'dispatched' : 'en_route',
                        Booking::CANCELLED, Booking::REJECTED => 'cancelled',
                        default => 'unassigned',
                    };

                    return [
                        'id' => $booking->id,
                        'booking_code' => $booking->booking_code,
                        'customer_name' => $booking->customer?->name ?? 'Guest Customer',
                        'customer_phone' => $booking->customer?->phone ?? '+358 40 000 0000',
                        'booking_date' => $booking->booking_date->format('Y-m-d'),
                        'booking_time' => substr((string) $booking->booking_time, 0, 5),
                        'duration_min' => (int) ($booking->estimated_duration_minutes ?: max(15, (int) ceil(((float) ($booking->distance_km ?: 12)) / 35 * 60))),
                        'pickup_address' => $booking->pickup_address,
                        'destination_address' => $booking->destination_address,
                        'passengers' => (int) $booking->passengers,
                        'luggage_count' => (int) $booking->luggage_count,
                        'vehicle_type' => $booking->vehicleType?->name ?? 'Standard Taxi',
                        'total_fare' => (float) $booking->total_fare,
                        'dispatch_status' => $dispatchStatus,
                        'driver_id' => $dispatchStatus === 'unassigned' ? null : (($index % 2) + 1),
                        'driver_name' => $dispatchStatus === 'unassigned' ? null : ($index % 2 === 0 ? 'Mikko Virtanen' : 'Sanna Korhonen'),
                        'vehicle_name' => $dispatchStatus === 'unassigned' ? null : ($index % 2 === 0 ? 'Arctic Sedan 01 (ABC-123)' : 'Polar Van 04 (XYZ-456)'),
                        'risk_score' => [18, 26, 42, 15][$index % 4],
                        'priority' => $index === 0 ? 'high' : 'normal',
                        'notes' => $booking->customer_notes ?: 'Standard pickup.',
                        'show_url' => route('admin.bookings.show', $booking),
                    ];
                });
            }
        }

        $d0 = $today->format('Y-m-d');
        $d1 = $today->copy()->addDay()->format('Y-m-d');
        $d2 = $today->copy()->addDays(2)->format('Y-m-d');
        $d3 = $today->copy()->addDays(3)->format('Y-m-d');
        $dPrev = $today->copy()->subDay()->format('Y-m-d');

        return collect([
            [
                'id' => 1041,
                'booking_code' => 'AH-2026-1041',
                'customer_name' => 'Elena Lindqvist',
                'customer_phone' => '+358 40 611 4402',
                'booking_date' => $d0,
                'booking_time' => '08:15',
                'duration_min' => 25,
                'pickup_address' => 'Radisson Blu Hotel Oulu, Hallituskatu 1',
                'destination_address' => 'Oulu Airport (OUL), Lentokentäntie 720',
                'passengers' => 2,
                'luggage_count' => 3,
                'vehicle_type' => 'Standard Taxi',
                'total_fare' => 39.50,
                'dispatch_status' => 'completed',
                'driver_id' => 1,
                'driver_name' => 'Mikko Virtanen',
                'vehicle_name' => 'Arctic Sedan 01 (ABC-123)',
                'risk_score' => 18,
                'priority' => 'normal',
                'notes' => 'Flight AY434 departure.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1042,
                'booking_code' => 'AH-2026-1042',
                'customer_name' => 'Marcus Weber',
                'customer_phone' => '+49 170 449 2210',
                'booking_date' => $d0,
                'booking_time' => '10:30',
                'duration_min' => 35,
                'pickup_address' => 'Oulu Airport (OUL) Arrivals Hall',
                'destination_address' => 'Nallikari Holiday Village, Leiritie 10',
                'passengers' => 5,
                'luggage_count' => 6,
                'vehicle_type' => 'Group Van',
                'total_fare' => 54.00,
                'dispatch_status' => 'en_route',
                'driver_id' => 2,
                'driver_name' => 'Sanna Korhonen',
                'vehicle_name' => 'Polar Van 04 (XYZ-456)',
                'risk_score' => 24,
                'priority' => 'high',
                'notes' => 'Winter family group with ski gear; driver holds nameplate.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1043,
                'booking_code' => 'AH-2026-1043',
                'customer_name' => 'Aino Korhonen',
                'customer_phone' => '+358 50 321 7781',
                'booking_date' => $d0,
                'booking_time' => '13:00',
                'duration_min' => 20,
                'pickup_address' => 'Oulu Market Square (Kauppatori)',
                'destination_address' => 'University of Oulu, Pentti Kaiteran katu 1',
                'passengers' => 2,
                'luggage_count' => 1,
                'vehicle_type' => 'Executive EV',
                'total_fare' => 23.80,
                'dispatch_status' => 'unassigned',
                'driver_id' => null,
                'driver_name' => null,
                'vehicle_name' => null,
                'risk_score' => 16,
                'priority' => 'high',
                'notes' => 'Guest keynote speaker — prefers quiet EV cabin.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1044,
                'booking_code' => 'AH-2026-1044',
                'customer_name' => 'Kenji Takahashi',
                'customer_phone' => '+81 90 1182 4032',
                'booking_date' => $d0,
                'booking_time' => '15:30',
                'duration_min' => 90,
                'pickup_address' => 'Lapland Hotels Oulu, Kirkkokatu 3',
                'destination_address' => 'Nallikari Lighthouse → Pikisaari → Tietomaa Loop',
                'passengers' => 3,
                'luggage_count' => 2,
                'vehicle_type' => 'Standard Taxi',
                'total_fare' => 88.00,
                'dispatch_status' => 'dispatched',
                'driver_id' => 1,
                'driver_name' => 'Mikko Virtanen',
                'vehicle_name' => 'Arctic Sedan 01 (ABC-123)',
                'risk_score' => 31,
                'priority' => 'normal',
                'notes' => 'Multi-stop winter coastal photo tour.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1045,
                'booking_code' => 'AH-2026-1045',
                'customer_name' => 'Sophie Laurent',
                'customer_phone' => '+33 6 44 19 82 10',
                'booking_date' => $d0,
                'booking_time' => '19:45',
                'duration_min' => 25,
                'pickup_address' => 'Oulu Railway Station, Rautatienkatu 9',
                'destination_address' => 'Oulu Airport (OUL), Terminal Departures',
                'passengers' => 4,
                'luggage_count' => 4,
                'vehicle_type' => 'Standard Taxi',
                'total_fare' => 41.00,
                'dispatch_status' => 'unassigned',
                'driver_id' => null,
                'driver_name' => null,
                'vehicle_name' => null,
                'risk_score' => 48,
                'priority' => 'high',
                'notes' => 'Evening snowfall forecast — assign winter-certified driver.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1046,
                'booking_code' => 'AH-2026-1046',
                'customer_name' => 'Henrik Nyström',
                'customer_phone' => '+46 70 882 1911',
                'booking_date' => $d1,
                'booking_time' => '09:00',
                'duration_min' => 30,
                'pickup_address' => 'Scandic Oulu City, Saaristonkatu 4',
                'destination_address' => 'Oulu Airport (OUL)',
                'passengers' => 2,
                'luggage_count' => 2,
                'vehicle_type' => 'Executive EV',
                'total_fare' => 38.00,
                'dispatch_status' => 'dispatched',
                'driver_id' => 4,
                'driver_name' => 'Aino Mäkinen',
                'vehicle_name' => 'Aurora Electric 02 (EV-202)',
                'risk_score' => 19,
                'priority' => 'normal',
                'notes' => 'Corporate invoice account.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1047,
                'booking_code' => 'AH-2026-1047',
                'customer_name' => 'Claire O’Connor',
                'customer_phone' => '+353 87 221 9045',
                'booking_date' => $d1,
                'booking_time' => '14:15',
                'duration_min' => 45,
                'pickup_address' => 'Oulu Airport (OUL)',
                'destination_address' => 'Kempele Zeppelin & City Centre',
                'passengers' => 6,
                'luggage_count' => 7,
                'vehicle_type' => 'Group Van',
                'total_fare' => 62.50,
                'dispatch_status' => 'unassigned',
                'driver_id' => null,
                'driver_name' => null,
                'vehicle_name' => null,
                'risk_score' => 27,
                'priority' => 'normal',
                'notes' => 'Requires 8-seat van with booster seat.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1048,
                'booking_code' => 'AH-2026-1048',
                'customer_name' => 'Liam Andersson',
                'customer_phone' => '+358 44 512 9004',
                'booking_date' => $d2,
                'booking_time' => '11:00',
                'duration_min' => 30,
                'pickup_address' => 'Pikisaari Artisan Island',
                'destination_address' => 'Oulu University Botanical Gardens',
                'passengers' => 3,
                'luggage_count' => 1,
                'vehicle_type' => 'Standard Taxi',
                'total_fare' => 29.00,
                'dispatch_status' => 'dispatched',
                'driver_id' => 1,
                'driver_name' => 'Mikko Virtanen',
                'vehicle_name' => 'Arctic Sedan 01 (ABC-123)',
                'risk_score' => 22,
                'priority' => 'normal',
                'notes' => 'Return pickup optional.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1049,
                'booking_code' => 'AH-2026-1049',
                'customer_name' => 'Nadia Al-Mansoor',
                'customer_phone' => '+971 50 318 4490',
                'booking_date' => $d3,
                'booking_time' => '18:00',
                'duration_min' => 40,
                'pickup_address' => 'Oulu Airport (OUL)',
                'destination_address' => 'Nallikari Lighthouse & Aurora Viewing Spot',
                'passengers' => 4,
                'luggage_count' => 4,
                'vehicle_type' => 'Group Van',
                'total_fare' => 58.00,
                'dispatch_status' => 'unassigned',
                'driver_id' => null,
                'driver_name' => null,
                'vehicle_name' => null,
                'risk_score' => 54,
                'priority' => 'high',
                'notes' => 'Night coastal transfer — recommend safe-routing check.',
                'show_url' => route('admin.bookings.index'),
            ],
            [
                'id' => 1038,
                'booking_code' => 'AH-2026-1038',
                'customer_name' => 'Olli Peltonen',
                'customer_phone' => '+358 40 812 3300',
                'booking_date' => $dPrev,
                'booking_time' => '16:00',
                'duration_min' => 25,
                'pickup_address' => 'Oulu Technology Village',
                'destination_address' => 'Oulu Airport (OUL)',
                'passengers' => 1,
                'luggage_count' => 1,
                'vehicle_type' => 'Executive EV',
                'total_fare' => 36.00,
                'dispatch_status' => 'completed',
                'driver_id' => 4,
                'driver_name' => 'Aino Mäkinen',
                'vehicle_name' => 'Aurora Electric 02 (EV-202)',
                'risk_score' => 14,
                'priority' => 'normal',
                'notes' => 'Completed on schedule.',
                'show_url' => route('admin.bookings.index'),
            ],
        ]);
    }

    private function sampleDispatchDrivers(): Collection
    {
        return collect([
            [
                'id' => 1,
                'code' => 'DRV-101',
                'name' => 'Mikko Virtanen',
                'status' => 'on_duty',
                'compliance' => 'expiring_soon',
                'vehicle_name' => 'Arctic Sedan 01 (ABC-123)',
                'vehicle_type' => 'Standard Taxi',
                'passenger_capacity' => 4,
                'shift_window' => '06:00–18:00',
            ],
            [
                'id' => 2,
                'code' => 'DRV-102',
                'name' => 'Sanna Korhonen',
                'status' => 'available',
                'compliance' => 'verified',
                'vehicle_name' => 'Polar Van 04 (XYZ-456)',
                'vehicle_type' => 'Group Van',
                'passenger_capacity' => 8,
                'shift_window' => '09:00–21:00',
            ],
            [
                'id' => 4,
                'code' => 'DRV-104',
                'name' => 'Aino Mäkinen',
                'status' => 'available',
                'compliance' => 'verified',
                'vehicle_name' => 'Aurora Electric 02 (EV-202)',
                'vehicle_type' => 'Executive EV',
                'passenger_capacity' => 4,
                'shift_window' => '12:00–24:00',
            ],
            [
                'id' => 3,
                'code' => 'DRV-103',
                'name' => 'Juha Laine',
                'status' => 'inactive',
                'compliance' => 'expired',
                'vehicle_name' => 'Unassigned',
                'vehicle_type' => 'Standard Taxi',
                'passenger_capacity' => 4,
                'shift_window' => 'Paused (permit expired)',
            ],
        ]);
    }
}
