<?php

namespace App\Http\Controllers;

use App\Models\Location;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Frontend UI controller for Phase 2 Task 5 (Safe-routing map visualization).
 * Supplies active Oulu locations plus structured ML safe-routing sample corridors
 * matching the agreed routing & ML prediction API contract.
 */
class SafeRoutingController extends Controller
{
    public function index(): View
    {
        $locations = $this->loadOuluLocations();

        return view('routes.safe-routing', [
            'locations' => $locations->values(),
            'initialPayload' => $this->sampleSafeRoutingPayload(),
            'presetCorridors' => $this->presetCorridors(),
        ]);
    }

    private function loadOuluLocations(): Collection
    {
        if (Schema::hasTable('locations')) {
            $live = Location::query()
                ->where('status', 'active')
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->orderBy('name')
                ->get(['id', 'name', 'address', 'latitude', 'longitude', 'category']);

            if ($live->count() >= 2) {
                return $live->map(fn (Location $loc): array => [
                    'id' => (string) $loc->id,
                    'name' => $loc->name,
                    'address' => $loc->address,
                    'lat' => (float) $loc->latitude,
                    'lng' => (float) $loc->longitude,
                    'category' => $loc->category,
                ]);
            }
        }

        return collect([
            ['id' => 'oulu-market', 'name' => 'Oulu Market Square', 'address' => 'Kauppatori, 90100 Oulu', 'lat' => 65.0136, 'lng' => 25.4648, 'category' => 'city_centre'],
            ['id' => 'oulu-airport', 'name' => 'Oulu Airport (OUL)', 'address' => 'Lentokentäntie 720, 90410 Oulu', 'lat' => 64.9296, 'lng' => 25.3546, 'category' => 'airport'],
            ['id' => 'nallikari', 'name' => 'Nallikari Lighthouse', 'address' => 'Nallikarinranta 15, 90510 Oulu', 'lat' => 65.0294, 'lng' => 25.4055, 'category' => 'coastal'],
            ['id' => 'oulu-station', 'name' => 'Oulu Railway Station', 'address' => 'Rautatienkatu 9, 90100 Oulu', 'lat' => 65.0117, 'lng' => 25.4839, 'category' => 'transport'],
            ['id' => 'oulu-uni', 'name' => 'University of Oulu', 'address' => 'Pentti Kaiteran katu 1, 90570 Oulu', 'lat' => 65.0593, 'lng' => 25.4663, 'category' => 'campus'],
            ['id' => 'pikisaari', 'name' => 'Pikisaari Artisan Island', 'address' => 'Pikisaarentie 15, 90100 Oulu', 'lat' => 65.0169, 'lng' => 25.4533, 'category' => 'culture'],
        ]);
    }

    private function presetCorridors(): array
    {
        return [
            ['id' => 'airport-transfer', 'label' => 'Market Square → Oulu Airport', 'origin' => 'Oulu Market Square', 'destination' => 'Oulu Airport (OUL)'],
            ['id' => 'coastal-tour', 'label' => 'Oulu Airport → Nallikari', 'origin' => 'Oulu Airport (OUL)', 'destination' => 'Nallikari Lighthouse'],
            ['id' => 'campus-commute', 'label' => 'Railway Station → University of Oulu', 'origin' => 'Oulu Railway Station', 'destination' => 'University of Oulu'],
        ];
    }

    private function sampleSafeRoutingPayload(): array
    {
        return [
            'source' => 'sample',
            'model_version' => 'arctic-risk-v0.9-sample',
            'evaluated_at' => now()->format('Y-m-d H:i'),
            'weather_context' => [
                'temperature_c' => -7,
                'condition' => 'Light snow & coastal wind',
                'visibility_km' => 6.5,
                'road_surface' => 'Packed winter snow · salted arterials',
            ],
            'hazard_zones' => [
                [
                    'id' => 'hz-1',
                    'title' => 'Oulunsalo Coastal Crosswind Stretch',
                    'severity' => 'moderate',
                    'risk_score' => 58,
                    'lat' => 64.9760,
                    'lng' => 25.4050,
                    'advisory' => 'Open coastal exposure with drifting snow patches across lane markings.',
                ],
                [
                    'id' => 'hz-2',
                    'title' => 'Oritkari Harbour Freight Corridor',
                    'severity' => 'high',
                    'risk_score' => 76,
                    'lat' => 64.9965,
                    'lng' => 25.4150,
                    'advisory' => 'Heavy truck rutting and black-ice reports near harbour access curves.',
                ],
                [
                    'id' => 'hz-3',
                    'title' => 'Kempele Junction Winter Plowing Active',
                    'severity' => 'low',
                    'risk_score' => 21,
                    'lat' => 64.9560,
                    'lng' => 25.4420,
                    'advisory' => 'Recently cleared & sanded arterial corridor with full street lighting.',
                ],
            ],
            'routes' => [
                [
                    'id' => 'route-safe',
                    'name' => 'Recommended Safe Route (Limingantie → Lentokentäntie)',
                    'tag' => 'Lowest risk',
                    'recommended' => true,
                    'distance_km' => 15.8,
                    'duration_min' => 22,
                    'estimated_fare' => 39.50,
                    'risk_score' => 18,
                    'risk_level' => 'low',
                    'confidence_pct' => 91,
                    'risk_breakdown' => [
                        'road_surface' => 15,
                        'lighting_visibility' => 12,
                        'traffic_conflicts' => 24,
                        'historical_incidents' => 21,
                    ],
                    'summary' => 'Maintained arterial corridor with full street lighting, recent snow clearance, and lowest historical winter incident density.',
                    'factors' => ['Recently plowed & sanded', 'Full LED street lighting', 'Low intersection conflict score'],
                    'segments' => [
                        [
                            'id' => 'seg-s1',
                            'name' => 'Kauppatori → Limingantie Arterial',
                            'length_km' => 4.6,
                            'risk_score' => 14,
                            'note' => 'Clear salted city arterial; steady visibility.',
                            'coordinates' => [[65.0136, 25.4648], [64.9980, 25.4712], [64.9830, 25.4650]],
                        ],
                        [
                            'id' => 'seg-s2',
                            'name' => 'Limingantie → Kempele Connector',
                            'length_km' => 6.4,
                            'risk_score' => 21,
                            'note' => 'Moderate commuter flow; fresh grit applied.',
                            'coordinates' => [[64.9830, 25.4650], [64.9725, 25.4580], [64.9560, 25.4420], [64.9482, 25.4190]],
                        ],
                        [
                            'id' => 'seg-s3',
                            'name' => 'Lentokentäntie Airport Approach',
                            'length_km' => 4.8,
                            'risk_score' => 19,
                            'note' => 'Priority airport maintenance corridor.',
                            'coordinates' => [[64.9482, 25.4190], [64.9380, 25.3880], [64.9296, 25.3546]],
                        ],
                    ],
                ],
                [
                    'id' => 'route-fastest',
                    'name' => 'Fastest Coastal Corridor (Oulunsalo Direct)',
                    'tag' => 'Fastest ETA',
                    'recommended' => false,
                    'distance_km' => 14.3,
                    'duration_min' => 19,
                    'estimated_fare' => 36.20,
                    'risk_score' => 46,
                    'risk_level' => 'moderate',
                    'confidence_pct' => 86,
                    'risk_breakdown' => [
                        'road_surface' => 54,
                        'lighting_visibility' => 49,
                        'traffic_conflicts' => 38,
                        'historical_incidents' => 43,
                    ],
                    'summary' => '3 minutes faster than the safest route, but passes through exposed coastal crosswind stretches near Oulunsalo.',
                    'factors' => ['Coastal crosswind gusts (11 m/s)', 'Unlit secondary stretch', '2 tighter roundabouts'],
                    'segments' => [
                        [
                            'id' => 'seg-f1',
                            'name' => 'City Centre → Nuottasaari',
                            'length_km' => 3.9,
                            'risk_score' => 28,
                            'note' => 'Busy evening junction.',
                            'coordinates' => [[65.0136, 25.4648], [65.0020, 25.4390], [64.9910, 25.4240]],
                        ],
                        [
                            'id' => 'seg-f2',
                            'name' => 'Oulunsalo Coastal Stretch',
                            'length_km' => 6.2,
                            'risk_score' => 58,
                            'note' => 'Drifting snow patches across open shoreline road.',
                            'coordinates' => [[64.9910, 25.4240], [64.9760, 25.4050], [64.9590, 25.3850]],
                        ],
                        [
                            'id' => 'seg-f3',
                            'name' => 'Terminal Loop Approach',
                            'length_km' => 4.2,
                            'risk_score' => 34,
                            'note' => 'Standard winter grip; moderate traffic.',
                            'coordinates' => [[64.9590, 25.3850], [64.9440, 25.3690], [64.9296, 25.3546]],
                        ],
                    ],
                ],
                [
                    'id' => 'route-harbour',
                    'name' => 'Harbour Industrial Bypass (Oritkari → Varjakka)',
                    'tag' => 'Higher risk',
                    'recommended' => false,
                    'distance_km' => 17.4,
                    'duration_min' => 27,
                    'estimated_fare' => 43.00,
                    'risk_score' => 71,
                    'risk_level' => 'elevated',
                    'confidence_pct' => 84,
                    'risk_breakdown' => [
                        'road_surface' => 79,
                        'lighting_visibility' => 72,
                        'traffic_conflicts' => 64,
                        'historical_incidents' => 69,
                    ],
                    'summary' => 'Industrial harbour bypass with lower plowing priority, heavy freight rutting, and localized black-ice advisories.',
                    'factors' => ['Black-ice advisory active', 'Heavy freight vehicle rutting', 'Lower winter maintenance priority'],
                    'segments' => [
                        [
                            'id' => 'seg-h1',
                            'name' => 'Oritkari Harbour Access Road',
                            'length_km' => 5.5,
                            'risk_score' => 78,
                            'note' => 'High-risk curve with freight traffic and black-ice warning.',
                            'coordinates' => [[65.0136, 25.4648], [65.0060, 25.4290], [64.9965, 25.4150]],
                        ],
                        [
                            'id' => 'seg-h2',
                            'name' => 'Oritkari → Varjakka Coastal Link',
                            'length_km' => 7.1,
                            'risk_score' => 69,
                            'note' => 'Slippery unlit bends near waterfront.',
                            'coordinates' => [[64.9965, 25.4150], [64.9780, 25.3820], [64.9560, 25.3490]],
                        ],
                        [
                            'id' => 'seg-h3',
                            'name' => 'Airport West Perimeter',
                            'length_km' => 4.8,
                            'risk_score' => 42,
                            'note' => 'Moderate visibility in light snow.',
                            'coordinates' => [[64.9560, 25.3490], [64.9410, 25.3480], [64.9296, 25.3546]],
                        ],
                    ],
                ],
            ],
        ];
    }
}
