<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\VehicleType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Frontend UI controller for Phase 2 Task 7 (Tourist journey and multi-stop planning interface).
 * Combines curated Oulu tourist POIs with active Location and VehicleType records.
 */
class JourneyPlannerController extends Controller
{
    public function index(): View
    {
        return view('journey.planner', [
            'attractions' => $this->loadAttractions()->values(),
            'vehicleTypes' => $this->loadVehicleTypes()->values(),
            'presetTours' => $this->presetTours(),
        ]);
    }

    private function loadAttractions(): Collection
    {
        $curated = collect([
            [
                'id' => 'poi-market',
                'name' => 'Oulu Market Square (Kauppatori)',
                'address' => 'Kauppatori, 90100 Oulu',
                'category' => 'City Centre',
                'lat' => 65.0136,
                'lng' => 25.4648,
                'default_stay' => 30,
                'highlight' => 'Iconic Toripolliisi statue, historic Market Hall & waterfront cafés.',
            ],
            [
                'id' => 'poi-nallikari',
                'name' => 'Nallikari Lighthouse & Winter Beach',
                'address' => 'Nallikarinranta 15, 90510 Oulu',
                'category' => 'Coastal',
                'lat' => 65.0294,
                'lng' => 25.4055,
                'default_stay' => 45,
                'highlight' => 'Frozen Bothnian Bay views, lighthouse tower & snow activities.',
            ],
            [
                'id' => 'poi-pikisaari',
                'name' => 'Pikisaari Artisan Island',
                'address' => 'Pikisaarentie 15, 90100 Oulu',
                'category' => 'Culture',
                'lat' => 65.0169,
                'lng' => 25.4533,
                'default_stay' => 40,
                'highlight' => 'Wooden studio district, local crafts & Sailor’s Home Museum.',
            ],
            [
                'id' => 'poi-tietomaa',
                'name' => 'Tietomaa Science Centre',
                'address' => 'Nahkatehtaankatu 6, 90130 Oulu',
                'category' => 'Culture',
                'lat' => 65.0185,
                'lng' => 25.4852,
                'default_stay' => 60,
                'highlight' => 'Finland’s oldest science centre with observation tower & exhibits.',
            ],
            [
                'id' => 'poi-hupisaaret',
                'name' => 'Hupisaaret City Park & Bridges',
                'address' => 'Hupisaartenpolku 13, 90130 Oulu',
                'category' => 'Nature',
                'lat' => 65.0205,
                'lng' => 25.4792,
                'default_stay' => 35,
                'highlight' => 'Scenic river islands, wooden footbridges & winter walking paths.',
            ],
            [
                'id' => 'poi-botanical',
                'name' => 'University of Oulu Botanical Gardens',
                'address' => 'Kaitoväylä 5, 90570 Oulu',
                'category' => 'Nature',
                'lat' => 65.0616,
                'lng' => 25.4655,
                'default_stay' => 45,
                'highlight' => 'Warm glass pyramid greenhouses (Romeo & Juliet) amid Arctic winter.',
            ],
            [
                'id' => 'poi-airport',
                'name' => 'Oulu Airport (OUL)',
                'address' => 'Lentokentäntie 720, 90410 Oulu',
                'category' => 'Transport',
                'lat' => 64.9296,
                'lng' => 25.3546,
                'default_stay' => 0,
                'highlight' => 'Direct terminal arrivals & departures curb pickup.',
            ],
            [
                'id' => 'poi-station',
                'name' => 'Oulu Railway Station',
                'address' => 'Rautatienkatu 9, 90100 Oulu',
                'category' => 'Transport',
                'lat' => 65.0117,
                'lng' => 25.4839,
                'default_stay' => 0,
                'highlight' => 'VR intercity rail hub right beside central hotels.',
            ],
        ]);

        if (Schema::hasTable('locations')) {
            $existingNames = $curated->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
            $extras = Location::query()
                ->where('status', 'active')
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('name')
                ->get()
                ->filter(fn (Location $loc) => ! in_array(mb_strtolower($loc->name), $existingNames, true))
                ->map(fn (Location $loc): array => [
                    'id' => 'loc-' . $loc->id,
                    'name' => $loc->name,
                    'address' => $loc->address,
                    'category' => \Illuminate\Support\Str::headline($loc->category ?: 'Local Stop'),
                    'lat' => (float) $loc->latitude,
                    'lng' => (float) $loc->longitude,
                    'default_stay' => 30,
                    'highlight' => $loc->description ?: 'Active Arctic Hero pickup & sightseeing point.',
                ]);

            return $curated->concat($extras);
        }

        return $curated;
    }

    private function loadVehicleTypes(): Collection
    {
        if (Schema::hasTable('vehicle_types')) {
            $live = VehicleType::query()->orderBy('base_fare')->get();
            if ($live->isNotEmpty()) {
                return $live->map(fn (VehicleType $vt): array => [
                    'id' => $vt->id,
                    'name' => $vt->name,
                    'passenger_capacity' => (int) $vt->passenger_capacity,
                    'luggage_capacity' => (int) $vt->luggage_capacity,
                    'base_fare' => (float) $vt->base_fare,
                    'per_km_rate' => (float) $vt->per_km_rate,
                    'per_minute_rate' => (float) $vt->per_minute_rate,
                ]);
            }
        }

        return collect([
            ['id' => 1, 'name' => 'Standard Taxi', 'passenger_capacity' => 4, 'luggage_capacity' => 3, 'base_fare' => 6.50, 'per_km_rate' => 1.85, 'per_minute_rate' => 0.35],
            ['id' => 2, 'name' => 'Executive EV', 'passenger_capacity' => 4, 'luggage_capacity' => 4, 'base_fare' => 9.50, 'per_km_rate' => 2.15, 'per_minute_rate' => 0.45],
            ['id' => 3, 'name' => 'Group Van (8 pax)', 'passenger_capacity' => 8, 'luggage_capacity' => 8, 'base_fare' => 12.00, 'per_km_rate' => 2.45, 'per_minute_rate' => 0.55],
        ]);
    }

    private function presetTours(): array
    {
        return [
            [
                'id' => 'arctic-coast-loop',
                'name' => 'Arctic Coast & Culture Loop',
                'summary' => '3.5 h highlights tour across Market Square, Pikisaari, Nallikari & Tietomaa.',
                'stop_ids' => ['poi-market', 'poi-pikisaari', 'poi-nallikari', 'poi-tietomaa'],
                'round_trip' => true,
            ],
            [
                'id' => 'airport-welcome',
                'name' => 'Airport to City Welcome Tour',
                'summary' => 'Scenic arrival transfer from OUL via Nallikari Lighthouse & Hupisaaret.',
                'stop_ids' => ['poi-airport', 'poi-nallikari', 'poi-hupisaaret', 'poi-market'],
                'round_trip' => false,
            ],
            [
                'id' => 'family-science',
                'name' => 'Winter Family & Botanical Half-Day',
                'summary' => 'Warm indoor highlights: Tietomaa Science Centre & Botanical Glass Pyramids.',
                'stop_ids' => ['poi-station', 'poi-tietomaa', 'poi-botanical', 'poi-market'],
                'round_trip' => false,
            ],
        ];
    }
}
