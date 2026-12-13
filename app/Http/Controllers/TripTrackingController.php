<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class TripTrackingController extends Controller
{
    public function show(string $token): View
    {
        $booking = $this->findByToken($token);

        return view('tracking.show', [
            'snapshot' => $this->serializePublicSnapshot($booking),
            'pollUrl' => route('api.track.status', $booking->tracking_token),
            'shareUrl' => route('track.show', $booking->tracking_token),
        ]);
    }

    public function status(string $token): JsonResponse
    {
        $booking = $this->findByToken($token);

        return response()->json([
            'status' => 'ok',
            'data' => $this->serializePublicSnapshot($booking),
        ]);
    }

    private function findByToken(string $token): Booking
    {
        return Booking::query()
            ->with(['driver', 'vehicle.vehicleType', 'vehicleType'])
            ->where('tracking_token', $token)
            ->firstOrFail();
    }

    /**
     * Strictly privacy-safe public trip snapshot (no customer email, phone, or internal admin notes).
     *
     * @return array<string, mixed>
     */
    private function serializePublicSnapshot(Booking $booking): array
    {
        $cancelled = in_array($booking->status, [Booking::CANCELLED, Booking::REJECTED], true)
            || $booking->dispatch_status === 'cancelled';

        $stage = match (true) {
            $cancelled => 'cancelled',
            $booking->status === Booking::COMPLETED || $booking->dispatch_status === 'completed' => 'completed',
            $booking->dispatch_status === 'arrived' => 'arrived',
            $booking->dispatch_status === 'en_route' => 'en_route',
            $booking->dispatch_status === 'dispatched' || $booking->driver_id !== null => 'dispatched',
            default => 'confirmed',
        };

        $stageMap = [
            'confirmed' => ['index' => 0, 'label' => 'Booking received', 'eta' => 'Awaiting driver dispatch'],
            'dispatched' => ['index' => 1, 'label' => 'Driver assigned', 'eta' => 'Scheduled for pickup at '.substr((string) $booking->booking_time, 0, 5)],
            'en_route' => ['index' => 2, 'label' => 'Driver en route', 'eta' => 'Approaching pickup point (est. 5–10 min)'],
            'arrived' => ['index' => 3, 'label' => 'Arrived at pickup', 'eta' => 'Your driver is waiting at the pickup location'],
            'completed' => ['index' => 4, 'label' => 'Trip completed', 'eta' => 'Arrived safely at destination'],
            'cancelled' => ['index' => -1, 'label' => 'Trip cancelled', 'eta' => 'This booking is no longer active'],
        ];

        $meta = $stageMap[$stage];
        $driverFirstName = $booking->driver
            ? explode(' ', trim($booking->driver->name))[0]
            : null;

        return [
            'booking_code' => $booking->booking_code,
            'booking_date' => $booking->booking_date?->format('D, M j, Y'),
            'booking_time' => substr((string) $booking->booking_time, 0, 5),
            'stage' => $stage,
            'stage_index' => $meta['index'],
            'stage_label' => $meta['label'],
            'eta_label' => $meta['eta'],
            'cancelled' => $cancelled,
            'pickup_address' => $booking->pickup_address,
            'destination_address' => $booking->destination_address,
            'pickup_lat' => $booking->pickup_lat ? (float) $booking->pickup_lat : 65.0136,
            'pickup_lng' => $booking->pickup_lng ? (float) $booking->pickup_lng : 25.4648,
            'destination_lat' => $booking->destination_lat ? (float) $booking->destination_lat : 64.9296,
            'destination_lng' => $booking->destination_lng ? (float) $booking->destination_lng : 25.3546,
            'distance_km' => $booking->distance_km ? (float) $booking->distance_km : null,
            'estimated_duration_minutes' => $booking->estimated_duration_minutes ? (int) $booking->estimated_duration_minutes : null,
            'passengers' => (int) $booking->passengers,
            'vehicle_class' => $booking->vehicleType?->name ?? 'Standard Taxi',
            'driver' => $booking->driver ? [
                'first_name' => $driverFirstName,
                'rating' => number_format((float) $booking->driver->rating, 1),
            ] : null,
            'vehicle' => $booking->vehicle ? [
                'name' => $booking->vehicle->name,
                'registration' => $booking->vehicle->registration_number,
                'color' => $booking->vehicle->color,
                'model' => trim(($booking->vehicle->brand ?? '').' '.($booking->vehicle->model ?? '')),
            ] : null,
            'updated_at' => $booking->updated_at?->format('H:i:s'),
        ];
    }
}
