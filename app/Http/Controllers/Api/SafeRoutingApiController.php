<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\Routing\RouteRecommendationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SafeRoutingApiController extends Controller
{
    public function __construct(private readonly RouteRecommendationService $recommendationService)
    {
    }

    public function evaluate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'origin' => ['required', 'array'],
            'origin.lat' => ['required', 'numeric', 'between:-90,90'],
            'origin.lng' => ['required', 'numeric', 'between:-180,180'],
            'origin.name' => ['nullable', 'string', 'max:255'],
            'origin.address' => ['nullable', 'string', 'max:255'],
            'destination' => ['required', 'array'],
            'destination.lat' => ['required', 'numeric', 'between:-90,90'],
            'destination.lng' => ['required', 'numeric', 'between:-180,180'],
            'destination.name' => ['nullable', 'string', 'max:255'],
            'destination.address' => ['nullable', 'string', 'max:255'],
            'time_window' => ['nullable', Rule::in(['daylight', 'evening', 'night'])],
            'preference' => ['nullable', Rule::in(['safest', 'balanced', 'fastest'])],
            'vehicle_type_id' => ['nullable', 'integer', 'exists:vehicle_types,id'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
        ]);

        $result = $this->recommendationService->recommend(
            [
                'lat' => (float) $data['origin']['lat'],
                'lng' => (float) $data['origin']['lng'],
                'name' => $data['origin']['name'] ?? 'Pickup',
                'address' => $data['origin']['address'] ?? null,
            ],
            [
                'lat' => (float) $data['destination']['lat'],
                'lng' => (float) $data['destination']['lng'],
                'name' => $data['destination']['name'] ?? 'Destination',
                'address' => $data['destination']['address'] ?? null,
            ],
            [
                'time_window' => $data['time_window'] ?? 'evening',
                'preference' => $data['preference'] ?? 'safest',
                'vehicle_type_id' => $data['vehicle_type_id'] ?? null,
                'booking_id' => $data['booking_id'] ?? null,
                'user_id' => $request->user()?->id,
            ]
        );

        return response()->json($result);
    }

    public function corridors(): JsonResponse
    {
        $locations = Location::query()
            ->where('status', 'active')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('name')
            ->get(['id', 'name', 'address', 'latitude', 'longitude', 'category'])
            ->map(fn (Location $loc): array => [
                'id' => $loc->id,
                'name' => $loc->name,
                'address' => $loc->address,
                'lat' => (float) $loc->latitude,
                'lng' => (float) $loc->longitude,
                'category' => $loc->category,
            ])
            ->values();

        return response()->json([
            'status' => 'ok',
            'locations' => $locations,
            'oulu_bounds' => config('phase2.routing.oulu_bounds'),
        ]);
    }
}
