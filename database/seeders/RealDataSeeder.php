<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\CompanySetting;
use App\Models\ContactSubmission;
use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\Location;
use App\Models\NotificationPreference;
use App\Models\PricingRule;
use App\Models\PromoCode;
use App\Models\Review;
use App\Models\RouteRiskPrediction;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleMaintenanceLog;
use App\Models\VehicleType;
use App\Notifications\CustomerRideAlert;
use App\Services\Booking\PromoCodeService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RealDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCompanySettings();
        [$admins, $customers] = $this->seedUsers();
        $vehicleTypes = $this->seedVehicleTypes();
        $vehicles = $this->seedVehicles($vehicleTypes);
        $this->seedPricingRules();
        $locations = $this->seedLocations();

        // Ensure Phase 2 core drivers, documents, assignments, and promo codes exist
        $this->call(Phase2Seeder::class);

        $drivers = $this->seedAdditionalDriversAndFleet($vehicles);
        $promos = $this->seedAdditionalPromoCodes();
        $bookings = $this->seedBookings($admins, $customers, $vehicleTypes, $vehicles, $drivers, $locations, $promos);
        $this->seedReviews($bookings);
        $this->seedRouteRiskPredictions($bookings, $customers, $locations);
        $this->seedContactSubmissions();
        $this->seedNotificationsAndPreferences($customers, $bookings);
    }

    private function seedCompanySettings(): void
    {
        $settings = [
            'name' => 'Arctic Hero Oy',
            'phone' => '+358 40 123 4567',
            'email' => 'dispatch@arctichero.fi',
            'website' => 'https://arctichero.fi',
            'company_number' => 'FI-3349182-7',
            'vat_number' => 'FI33491827',
            'service_area' => 'Oulu, Oulunsalo, Kempele, Haukipudas & Hailuoto Ferry',
            'booking_advance_days' => '365',
        ];

        foreach ($settings as $key => $value) {
            CompanySetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }

    /**
     * @return array{0: array<string, User>, 1: array<string, User>}
     */
    private function seedUsers(): array
    {
        $adminSpecs = [
            'primary' => [
                'name' => 'Arctic Hero Admin',
                'email' => 'admin@example.com',
                'phone' => '+358 40 123 4567',
                'password' => 'ChangeMe123!',
            ],
            'ops' => [
                'name' => 'Katriina Salonen',
                'email' => 'operations@arctichero.fi',
                'phone' => '+358 40 821 4400',
                'password' => 'ChangeMe123!',
            ],
        ];

        $admins = [];
        foreach ($adminSpecs as $key => $spec) {
            $admins[$key] = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'phone' => $spec['phone'],
                    'password' => Hash::make($spec['password']),
                    'role' => 'admin',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
        }

        $customerSpecs = [
            'aino' => ['name' => 'Aino Korhonen', 'email' => 'aino.korhonen@example.com', 'phone' => '+358 44 555 1200'],
            'lukas' => ['name' => 'Lukas Weber', 'email' => 'lukas.weber@example.com', 'phone' => '+49 170 554 2810'],
            'emilia' => ['name' => 'Emilia Lindholm', 'email' => 'emilia.lindholm@example.com', 'phone' => '+358 40 612 9084'],
            'kenji' => ['name' => 'Kenji Takahashi', 'email' => 'kenji.takahashi@example.com', 'phone' => '+81 90 4821 3390'],
            'sophie' => ['name' => 'Sophie Laurent', 'email' => 'sophie.laurent@example.com', 'phone' => '+33 6 48 12 77 35'],
            'markus' => ['name' => 'Markus Heikkinen', 'email' => 'markus.heikkinen@example.com', 'phone' => '+358 50 388 7421'],
            'claire' => ['name' => 'Claire Bennett', 'email' => 'claire.bennett@example.com', 'phone' => '+44 7700 900412'],
            'olli' => ['name' => 'Olli Järvinen', 'email' => 'olli.jarvinen@example.com', 'phone' => '+358 40 773 1902'],
            'hannah' => ['name' => 'Hannah Sørensen', 'email' => 'hannah.sorensen@example.com', 'phone' => '+45 28 41 66 90'],
            'david' => ['name' => 'David Chen', 'email' => 'david.chen@example.com', 'phone' => '+1 415 555 0194'],
        ];

        $customers = [];
        foreach ($customerSpecs as $key => $spec) {
            $customers[$key] = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'phone' => $spec['phone'],
                    'password' => Hash::make('password'),
                    'role' => 'customer',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
        }

        return [$admins, $customers];
    }

    /**
     * @return array<string, VehicleType>
     */
    private function seedVehicleTypes(): array
    {
        $types = [
            'standard' => [
                'name' => 'Standard Taxi',
                'description' => 'Comfortable winter-equipped taxi for everyday journeys around Oulu.',
                'passenger_capacity' => 4,
                'luggage_capacity' => 2,
                'base_fare' => 10.00,
                'per_km_rate' => 1.50,
                'per_minute_rate' => 0.20,
                'status' => 'active',
            ],
            'premium' => [
                'name' => 'Premium Taxi',
                'description' => 'Spacious and quiet executive vehicle for business and airport journeys.',
                'passenger_capacity' => 4,
                'luggage_capacity' => 3,
                'base_fare' => 14.00,
                'per_km_rate' => 1.85,
                'per_minute_rate' => 0.25,
                'status' => 'active',
            ],
            'minivan' => [
                'name' => 'Minivan',
                'description' => 'Practical group transportation for up to seven passengers with winter gear.',
                'passenger_capacity' => 7,
                'luggage_capacity' => 5,
                'base_fare' => 16.00,
                'per_km_rate' => 2.10,
                'per_minute_rate' => 0.30,
                'status' => 'active',
            ],
            'ev' => [
                'name' => 'Arctic EV Executive',
                'description' => 'Zero-emission all-wheel-drive electric SUV tuned for sub-zero Oulu roads.',
                'passenger_capacity' => 4,
                'luggage_capacity' => 3,
                'base_fare' => 15.00,
                'per_km_rate' => 1.90,
                'per_minute_rate' => 0.25,
                'status' => 'active',
            ],
        ];

        $saved = [];
        foreach ($types as $key => $attrs) {
            $saved[$key] = VehicleType::updateOrCreate(['name' => $attrs['name']], $attrs);
        }

        return $saved;
    }

    /**
     * @param  array<string, VehicleType>  $vehicleTypes
     * @return array<string, Vehicle>
     */
    private function seedVehicles(array $vehicleTypes): array
    {
        $specs = [
            'OUX-101' => [
                'vehicle_type_id' => $vehicleTypes['standard']->id,
                'name' => 'Aurora 01',
                'brand' => 'Toyota',
                'model' => 'Corolla Hybrid',
                'color' => 'White',
                'year' => 2023,
                'status' => 'active',
                'odometer_km' => 44820,
                'next_service_km' => 50000,
                'next_service_date' => today()->addDays(24),
                'winter_tires' => 'Studded Nokian Hakkapeliitta 10',
            ],
            'OUX-202' => [
                'vehicle_type_id' => $vehicleTypes['premium']->id,
                'name' => 'Aurora 02',
                'brand' => 'Mercedes-Benz',
                'model' => 'E-Class 4MATIC',
                'color' => 'Obsidian Black',
                'year' => 2024,
                'status' => 'active',
                'odometer_km' => 31450,
                'next_service_km' => 45000,
                'next_service_date' => today()->addDays(42),
                'winter_tires' => 'Studded Nokian Hakkapeliitta 10',
            ],
            'OUX-303' => [
                'vehicle_type_id' => $vehicleTypes['minivan']->id,
                'name' => 'Aurora 03',
                'brand' => 'Volkswagen',
                'model' => 'Caravelle 4Motion',
                'color' => 'Silver',
                'year' => 2023,
                'status' => 'active',
                'odometer_km' => 68900,
                'next_service_km' => 75000,
                'next_service_date' => today()->addDays(18),
                'winter_tires' => 'Studded Nokian Hakkapeliitta C4',
            ],
            'OUX-404' => [
                'vehicle_type_id' => $vehicleTypes['ev']->id,
                'name' => 'Aurora 04',
                'brand' => 'Volvo',
                'model' => 'EX40 Twin Motor',
                'color' => 'Fjord Blue',
                'year' => 2025,
                'status' => 'active',
                'odometer_km' => 18240,
                'next_service_km' => 30000,
                'next_service_date' => today()->addDays(65),
                'winter_tires' => 'Studded Nokian Hakkapeliitta 10 EV',
            ],
            'OUX-505' => [
                'vehicle_type_id' => $vehicleTypes['standard']->id,
                'name' => 'Aurora 05',
                'brand' => 'Skoda',
                'model' => 'Superb Combi 4x4',
                'color' => 'Graphite Grey',
                'year' => 2024,
                'status' => 'active',
                'odometer_km' => 37110,
                'next_service_km' => 45000,
                'next_service_date' => today()->addDays(35),
                'winter_tires' => 'Studded Nokian Hakkapeliitta 10',
            ],
            'OUX-606' => [
                'vehicle_type_id' => $vehicleTypes['minivan']->id,
                'name' => 'Aurora 06',
                'brand' => 'Mercedes-Benz',
                'model' => 'V-Class 300d AWD',
                'color' => 'Arctic White',
                'year' => 2023,
                'status' => 'maintenance',
                'odometer_km' => 79600,
                'next_service_km' => 80000,
                'next_service_date' => today()->addDays(2),
                'winter_tires' => 'Studded Nokian Hakkapeliitta C4',
            ],
        ];

        $saved = [];
        foreach ($specs as $reg => $attrs) {
            $saved[$reg] = Vehicle::updateOrCreate(['registration_number' => $reg], $attrs);
        }

        return $saved;
    }

    private function seedPricingRules(): void
    {
        $rules = [
            [
                'name' => 'Standard daytime pricing',
                'description' => 'Default daytime fare profile for active vehicle types across Oulu.',
                'extra_charge' => 0.00,
                'status' => 'active',
            ],
            [
                'name' => 'Late-night & Arctic winter surcharge',
                'description' => 'Applied for late-evening pickups (22:00–06:00) and severe snow conditions.',
                'extra_charge' => 6.50,
                'status' => 'active',
            ],
            [
                'name' => 'Oulu Airport terminal meet & greet',
                'description' => 'Includes flight delay monitoring and arrivals-hall pickup signage.',
                'extra_charge' => 4.00,
                'status' => 'active',
            ],
        ];

        foreach ($rules as $rule) {
            PricingRule::updateOrCreate(['name' => $rule['name']], $rule);
        }
    }

    /**
     * @return array<string, Location>
     */
    private function seedLocations(): array
    {
        $specs = [
            'airport' => [
                'name' => 'Oulu Airport',
                'description' => 'The main airport serving the Oulu and Northern Ostrobothnia region.',
                'address' => 'Lentokentäntie 720, Oulunsalo',
                'latitude' => 64.9301000,
                'longitude' => 25.3546000,
                'category' => 'airport',
                'status' => 'active',
            ],
            'station' => [
                'name' => 'Oulu Railway Station',
                'description' => 'Central VR railway hub connecting Oulu with Helsinki, Tampere, and Rovaniemi.',
                'address' => 'Rautatienkatu 11 A, Oulu',
                'latitude' => 65.0114000,
                'longitude' => 25.4836000,
                'category' => 'transport_hub',
                'status' => 'active',
            ],
            'cathedral' => [
                'name' => 'Oulu Cathedral',
                'description' => 'Historic neoclassical cathedral in the heart of Oulu city centre.',
                'address' => 'Kirkkokatu 3 A, Oulu',
                'latitude' => 65.0124000,
                'longitude' => 25.4682000,
                'category' => 'tourist_attraction',
                'status' => 'active',
            ],
            'nallikari' => [
                'name' => 'Nallikari Beach',
                'description' => 'Iconic seaside lighthouse and frozen Bothnian Bay sunset destination.',
                'address' => 'Nallikarinranta, Oulu',
                'latitude' => 65.0173000,
                'longitude' => 25.4352000,
                'category' => 'tourist_attraction',
                'status' => 'active',
            ],
            'market' => [
                'name' => 'Oulu Market Square',
                'description' => 'Waterfront square beside the historic Market Hall and Toripolliisi statue.',
                'address' => 'Kauppatori, Oulu',
                'latitude' => 65.0141000,
                'longitude' => 25.4698000,
                'category' => 'tourist_attraction',
                'status' => 'active',
            ],
            'university' => [
                'name' => 'University of Oulu (Linnanmaa)',
                'description' => 'Main research campus in Linnanmaa, northern Oulu.',
                'address' => 'Pentti Kaiteran katu 1, Oulu',
                'latitude' => 65.0593000,
                'longitude' => 25.4663000,
                'category' => 'landmark',
                'status' => 'active',
            ],
            'tietomaa' => [
                'name' => 'Tietomaa Science Centre',
                'description' => 'Finland\'s first science centre featuring observation tower views.',
                'address' => 'Nahkatehtaankatu 6, Oulu',
                'latitude' => 65.0185000,
                'longitude' => 25.4852000,
                'category' => 'tourist_attraction',
                'status' => 'active',
            ],
            'radisson' => [
                'name' => 'Radisson Blu Hotel Oulu',
                'description' => 'Waterfront business and tourist hotel near Oulu Market Square.',
                'address' => 'Hallituskatu 1, Oulu',
                'latitude' => 65.0146000,
                'longitude' => 25.4633000,
                'category' => 'hotel',
                'status' => 'active',
            ],
            'lapland_hotel' => [
                'name' => 'Lapland Hotels Oulu',
                'description' => 'Nordic-inspired hotel opposite Oulu Cathedral park.',
                'address' => 'Kirkkokatu 3, Oulu',
                'latitude' => 65.0129000,
                'longitude' => 25.4737000,
                'category' => 'hotel',
                'status' => 'active',
            ],
            'koiteli' => [
                'name' => 'Koitelinkoski Rapids',
                'description' => 'Scenic Kiiminkijoki river rapids and popular aurora viewing spot.',
                'address' => 'Koitelinkoskentie 450, Kiiminki',
                'latitude' => 65.1345000,
                'longitude' => 25.7364000,
                'category' => 'tourist_attraction',
                'status' => 'active',
            ],
        ];

        $saved = [];
        foreach ($specs as $key => $attrs) {
            $saved[$key] = Location::updateOrCreate(['name' => $attrs['name']], $attrs);
        }

        return $saved;
    }

    /**
     * @param  array<string, Vehicle>  $vehicles
     * @return array<string, Driver>
     */
    private function seedAdditionalDriversAndFleet(array $vehicles): array
    {
        $extraDrivers = [
            [
                'code' => 'DRV-105',
                'name' => 'Eero Nieminen',
                'email' => 'eero.nieminen@arctichero.fi',
                'phone' => '+358 40 618 3305',
                'license_number' => 'FI-OUL-77219',
                'license_expires_at' => '2028-11-20',
                'status' => Driver::STATUS_AVAILABLE,
                'shift_zone' => 'Group Tours & Koitelinkoski',
                'languages' => 'Finnish, English, Norwegian',
                'emergency_contact' => 'Päivi Nieminen · +358 40 618 3300',
                'rating' => 4.85,
                'on_time_rate' => 96,
                'joined_at' => '2025-04-08',
                'notes' => 'Specialist in 7-passenger airport and ski-luggage group transfers.',
                'documents' => [
                    ['document_type' => 'Taxi Driver Permit', 'document_number' => 'TDP-7721', 'issued_at' => '2024-11-20', 'expires_at' => '2028-11-20', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'eero-tdp-7721.pdf'],
                    ['document_type' => 'Winter Driving Certificate', 'document_number' => 'WDC-5501', 'issued_at' => '2025-10-15', 'expires_at' => '2027-10-15', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'eero-winter-cert.pdf'],
                ],
            ],
            [
                'code' => 'DRV-106',
                'name' => 'Laura Koskinen',
                'email' => 'laura.koskinen@arctichero.fi',
                'phone' => '+358 45 219 6640',
                'license_number' => 'FI-OUL-98314',
                'license_expires_at' => '2029-05-01',
                'status' => Driver::STATUS_ON_DUTY,
                'shift_zone' => 'City Centre & Linnanmaa EV Corridor',
                'languages' => 'Finnish, English, Swedish, Spanish',
                'emergency_contact' => 'Antti Koskinen · +358 45 219 6600',
                'rating' => 4.95,
                'on_time_rate' => 99,
                'joined_at' => '2025-07-01',
                'notes' => 'Arctic EV Executive specialist with high corporate traveler ratings.',
                'documents' => [
                    ['document_type' => 'Taxi Driver Permit', 'document_number' => 'TDP-9831', 'issued_at' => '2025-05-01', 'expires_at' => '2029-05-01', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'laura-tdp-9831.pdf'],
                    ['document_type' => 'EV High-Voltage Safety Briefing', 'document_number' => 'EVS-2040', 'issued_at' => '2025-07-10', 'expires_at' => '2028-07-10', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'laura-ev-safety.pdf'],
                ],
            ],
        ];

        foreach ($extraDrivers as $spec) {
            $docs = $spec['documents'];
            unset($spec['documents']);

            $driver = Driver::updateOrCreate(['code' => $spec['code']], $spec);
            foreach ($docs as $doc) {
                DriverDocument::updateOrCreate(
                    ['driver_id' => $driver->id, 'document_number' => $doc['document_number']],
                    $doc
                );
            }
        }

        // Link portal user accounts for DRV-102 and DRV-106 as well (DRV-101 already linked by Phase2Seeder)
        foreach (['DRV-102', 'DRV-106'] as $code) {
            $driver = Driver::where('code', $code)->first();
            if ($driver && $driver->user_id === null) {
                $user = User::firstOrCreate(
                    ['email' => $driver->email],
                    [
                        'name' => $driver->name,
                        'phone' => $driver->phone,
                        'role' => 'driver',
                        'status' => 'active',
                        'password' => Hash::make('password'),
                        'email_verified_at' => now(),
                    ]
                );
                $driver->update(['user_id' => $user->id]);
            }
        }

        $drivers = Driver::all()->keyBy('code')->all();

        // Ensure clean active assignments for OUX-101..OUX-404
        $pairings = [
            'OUX-101' => ['driver' => 'DRV-101', 'shift' => 'Morning (06:00–14:00)'],
            'OUX-202' => ['driver' => 'DRV-102', 'shift' => 'Midday (10:00–18:00)'],
            'OUX-303' => ['driver' => 'DRV-105', 'shift' => 'Evening (14:00–22:00)'],
            'OUX-404' => ['driver' => 'DRV-106', 'shift' => 'Midday (10:00–18:00)'],
        ];

        foreach ($pairings as $reg => $pair) {
            $vehicle = $vehicles[$reg] ?? null;
            $driver = $drivers[$pair['driver']] ?? null;
            if (! $vehicle || ! $driver) {
                continue;
            }
            VehicleAssignment::firstOrCreate(
                ['vehicle_id' => $vehicle->id, 'is_active' => true],
                [
                    'driver_id' => $driver->id,
                    'shift_window' => $pair['shift'],
                    'starts_at' => now()->subDays(5),
                ]
            );
        }

        // Realistic maintenance logs across all statuses
        $logs = [
            [
                'reg' => 'OUX-606',
                'service_type' => '80,000 km AWD Differential & Cabin Heater Overhaul',
                'priority' => 'high',
                'scheduled_date' => today(),
                'workshop' => 'Wetteri Oulu Äimärautio',
                'odometer_km' => 79600,
                'estimated_cost' => 840.00,
                'status' => VehicleMaintenanceLog::STATUS_IN_PROGRESS,
                'notes' => 'Vehicle held from dispatch until auxiliary heater diagnostics pass.',
            ],
            [
                'reg' => 'OUX-202',
                'service_type' => '30,000 km 4MATIC Brake Fluid & Alignment',
                'priority' => 'low',
                'scheduled_date' => today()->subDays(12),
                'completed_date' => today()->subDays(12),
                'workshop' => 'Pörhön Autoliike Oulu',
                'odometer_km' => 30100,
                'estimated_cost' => 420.00,
                'actual_cost' => 395.00,
                'status' => VehicleMaintenanceLog::STATUS_COMPLETED,
                'notes' => 'Completed ahead of schedule; alignment within factory spec.',
            ],
            [
                'reg' => 'OUX-303',
                'service_type' => 'Sliding Door Weather-Seal & Battery Load Test',
                'priority' => 'moderate',
                'scheduled_date' => today()->subDays(3),
                'workshop' => 'Oulu AutoHuolto Limingantulli',
                'odometer_km' => 68900,
                'estimated_cost' => 275.00,
                'status' => VehicleMaintenanceLog::STATUS_OVERDUE,
                'notes' => 'Rescheduled due to peak weekend airport demand; book workshop slot.',
            ],
        ];

        foreach ($logs as $log) {
            $vehicle = $vehicles[$log['reg']] ?? null;
            if (! $vehicle) {
                continue;
            }
            unset($log['reg']);
            VehicleMaintenanceLog::firstOrCreate(
                ['vehicle_id' => $vehicle->id, 'service_type' => $log['service_type']],
                $log
            );
        }

        return $drivers;
    }

    /**
     * @return array<string, PromoCode>
     */
    private function seedAdditionalPromoCodes(): array
    {
        $extras = [
            [
                'code' => 'ARCTIC20',
                'title' => 'Aurora Season 20% Off Group & Scenic Rides',
                'discount_type' => PromoCode::TYPE_PERCENTAGE,
                'discount_value' => 20.00,
                'min_fare' => 40.00,
                'max_discount' => 30.00,
                'usage_limit' => 100,
                'expires_at' => today()->addMonths(4),
                'is_active' => true,
            ],
            [
                'code' => 'WELCOME5',
                'title' => 'First Ride in Oulu €5 Discount',
                'discount_type' => PromoCode::TYPE_FIXED,
                'discount_value' => 5.00,
                'min_fare' => 12.00,
                'usage_limit' => 500,
                'expires_at' => today()->addMonths(8),
                'is_active' => true,
            ],
            [
                'code' => 'SUMMER25',
                'title' => 'Midnight Sun Summer Promo (Expired)',
                'discount_type' => PromoCode::TYPE_PERCENTAGE,
                'discount_value' => 10.00,
                'min_fare' => 20.00,
                'max_discount' => 15.00,
                'usage_limit' => 80,
                'expires_at' => today()->subDays(20),
                'is_active' => true,
            ],
        ];

        foreach ($extras as $promo) {
            PromoCode::updateOrCreate(['code' => $promo['code']], $promo);
        }

        return PromoCode::all()->keyBy('code')->all();
    }

    /**
     * @param  array<string, User>  $admins
     * @param  array<string, User>  $customers
     * @param  array<string, VehicleType>  $vehicleTypes
     * @param  array<string, Vehicle>  $vehicles
     * @param  array<string, Driver>  $drivers
     * @param  array<string, Location>  $locations
     * @param  array<string, PromoCode>  $promos
     * @return array<string, Booking>
     */
    private function seedBookings(
        array $admins,
        array $customers,
        array $vehicleTypes,
        array $vehicles,
        array $drivers,
        array $locations,
        array $promos
    ): array {
        $adminId = $admins['primary']->id;

        $specs = [
            // --- 12 COMPLETED BOOKINGS OVER THE LAST 28 DAYS (populates Analytics, Reviews, Receipts) ---
            [
                'code' => 'AH-2026-1001',
                'customer' => 'lukas',
                'from' => 'airport',
                'to' => 'radisson',
                'day_offset' => -25,
                'time' => '09:15:00',
                'passengers' => 2,
                'luggage' => 3,
                'type' => 'premium',
                'driver' => 'DRV-101',
                'vehicle' => 'OUX-101',
                'distance' => 15.4,
                'duration' => 21,
                'extra' => 4.00,
                'promo' => 'AIRPORT10',
                'risk' => 24,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Flight AY433 from Helsinki. Meet at arrivals gate.',
            ],
            [
                'code' => 'AH-2026-1002',
                'customer' => 'emilia',
                'from' => 'station',
                'to' => 'university',
                'day_offset' => -22,
                'time' => '08:30:00',
                'passengers' => 1,
                'luggage' => 1,
                'type' => 'standard',
                'driver' => 'DRV-102',
                'vehicle' => 'OUX-202',
                'distance' => 7.2,
                'duration' => 14,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 18,
                'route_id' => 'corridor-linnanmaa-main',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Drop off at Linnanmaa main entrance 2T.',
            ],
            [
                'code' => 'AH-2026-1003',
                'customer' => 'kenji',
                'from' => 'lapland_hotel',
                'to' => 'koiteli',
                'day_offset' => -19,
                'time' => '19:30:00',
                'passengers' => 4,
                'luggage' => 2,
                'type' => 'minivan',
                'driver' => 'DRV-105',
                'vehicle' => 'OUX-303',
                'distance' => 26.8,
                'duration' => 34,
                'extra' => 6.50,
                'promo' => 'ARCTIC20',
                'risk' => 46,
                'route_id' => 'corridor-kiiminki-salted',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Northern Lights photography trip with tripods.',
            ],
            [
                'code' => 'AH-2026-1004',
                'customer' => 'aino',
                'from' => 'cathedral',
                'to' => 'nallikari',
                'day_offset' => -16,
                'time' => '14:00:00',
                'passengers' => 2,
                'luggage' => 1,
                'type' => 'ev',
                'driver' => 'DRV-106',
                'vehicle' => 'OUX-404',
                'distance' => 4.8,
                'duration' => 11,
                'extra' => 0.00,
                'promo' => 'WELCOME5',
                'risk' => 22,
                'route_id' => 'corridor-hietasaari-coastal',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'pay_directly',
                'payment_status' => 'paid',
                'notes' => 'Drop near Nallikari Lighthouse.',
            ],
            [
                'code' => 'AH-2026-1005',
                'customer' => 'sophie',
                'from' => 'airport',
                'to' => 'lapland_hotel',
                'day_offset' => -13,
                'time' => '16:45:00',
                'passengers' => 3,
                'luggage' => 4,
                'type' => 'minivan',
                'driver' => 'DRV-105',
                'vehicle' => 'OUX-303',
                'distance' => 15.8,
                'duration' => 23,
                'extra' => 4.00,
                'promo' => 'OULU15',
                'risk' => 31,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Two ski bags included.',
            ],
            [
                'code' => 'AH-2026-1006',
                'customer' => 'markus',
                'from' => 'university',
                'to' => 'airport',
                'day_offset' => -10,
                'time' => '06:15:00',
                'passengers' => 1,
                'luggage' => 2,
                'type' => 'ev',
                'driver' => 'DRV-106',
                'vehicle' => 'OUX-404',
                'distance' => 21.3,
                'duration' => 26,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 29,
                'route_id' => 'corridor-vt4-bypass',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'invoice',
                'payment_status' => 'paid',
                'notes' => 'University research travel receipt required.',
            ],
            [
                'code' => 'AH-2026-1007',
                'customer' => 'claire',
                'from' => 'market',
                'to' => 'tietomaa',
                'day_offset' => -8,
                'time' => '11:20:00',
                'passengers' => 3,
                'luggage' => 0,
                'type' => 'standard',
                'driver' => 'DRV-101',
                'vehicle' => 'OUX-101',
                'distance' => 2.9,
                'duration' => 9,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 15,
                'route_id' => 'corridor-city-grid',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Family museum visit.',
            ],
            [
                'code' => 'AH-2026-1008',
                'customer' => 'olli',
                'from' => 'airport',
                'to' => 'station',
                'day_offset' => -6,
                'time' => '18:10:00',
                'passengers' => 1,
                'luggage' => 1,
                'type' => 'premium',
                'driver' => 'DRV-102',
                'vehicle' => 'OUX-202',
                'distance' => 15.9,
                'duration' => 22,
                'extra' => 4.00,
                'promo' => 'AIRPORT10',
                'risk' => 38,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Connecting to 19:05 VR InterCity train.',
            ],
            [
                'code' => 'AH-2026-1009',
                'customer' => 'hannah',
                'from' => 'radisson',
                'to' => 'nallikari',
                'day_offset' => -5,
                'time' => '15:00:00',
                'passengers' => 2,
                'luggage' => 1,
                'type' => 'ev',
                'driver' => 'DRV-106',
                'vehicle' => 'OUX-404',
                'distance' => 4.4,
                'duration' => 10,
                'extra' => 0.00,
                'promo' => 'OULU15',
                'risk' => 26,
                'route_id' => 'corridor-hietasaari-coastal',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Sunset visit to frozen bay.',
            ],
            [
                'code' => 'AH-2026-1010',
                'customer' => 'david',
                'from' => 'airport',
                'to' => 'university',
                'day_offset' => -4,
                'time' => '10:30:00',
                'passengers' => 2,
                'luggage' => 3,
                'type' => 'premium',
                'driver' => 'DRV-101',
                'vehicle' => 'OUX-101',
                'distance' => 21.6,
                'duration' => 27,
                'extra' => 4.00,
                'promo' => null,
                'risk' => 33,
                'route_id' => 'corridor-vt4-bypass',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Polar Bear Pitching / 6G Flagship conference guests.',
            ],
            [
                'code' => 'AH-2026-1011',
                'customer' => 'aino',
                'from' => 'radisson',
                'to' => 'koiteli',
                'day_offset' => -2,
                'time' => '13:00:00',
                'passengers' => 5,
                'luggage' => 2,
                'type' => 'minivan',
                'driver' => 'DRV-105',
                'vehicle' => 'OUX-303',
                'distance' => 27.1,
                'duration' => 35,
                'extra' => 0.00,
                'promo' => 'OULU15',
                'risk' => 58,
                'route_id' => 'corridor-kiiminki-salted',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Scenic winter walk at Koitelinkoski.',
                'itinerary' => [
                    ['name' => 'Radisson Blu Hotel Oulu', 'dwell_min' => 0],
                    ['name' => 'Tietomaa Science Centre', 'dwell_min' => 25],
                    ['name' => 'Koitelinkoski Rapids', 'dwell_min' => 60],
                ],
            ],
            [
                'code' => 'AH-2026-1012',
                'customer' => 'lukas',
                'from' => 'lapland_hotel',
                'to' => 'airport',
                'day_offset' => -1,
                'time' => '07:45:00',
                'passengers' => 2,
                'luggage' => 3,
                'type' => 'premium',
                'driver' => 'DRV-101',
                'vehicle' => 'OUX-101',
                'distance' => 15.7,
                'duration' => 21,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 21,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::COMPLETED,
                'dispatch' => 'completed',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'paid',
                'notes' => 'Early morning departure to Munich via Helsinki.',
            ],

            // --- 4 ACTIVE / TODAY TRIPS (populates Driver Portal /driver & Live Tracking /track/{token}) ---
            [
                'code' => 'AH-2026-2001',
                'customer' => 'aino',
                'from' => 'airport',
                'to' => 'radisson',
                'day_offset' => 0,
                'time' => now()->addMinutes(35)->format('H:i:00'),
                'passengers' => 2,
                'luggage' => 2,
                'type' => 'standard',
                'driver' => 'DRV-101',
                'vehicle' => 'OUX-101',
                'distance' => 15.4,
                'duration' => 21,
                'extra' => 4.00,
                'promo' => 'OULU15',
                'risk' => 27,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::CONFIRMED,
                'dispatch' => 'en_route',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'pending',
                'notes' => 'Driver en route to Oulu Airport terminal doors.',
                'tracking_token' => 'oulu-live-track-demo-01',
            ],
            [
                'code' => 'AH-2026-2002',
                'customer' => 'kenji',
                'from' => 'cathedral',
                'to' => 'nallikari',
                'day_offset' => 0,
                'time' => now()->addHours(2)->format('H:i:00'),
                'passengers' => 3,
                'luggage' => 1,
                'type' => 'standard',
                'driver' => 'DRV-101',
                'vehicle' => 'OUX-101',
                'distance' => 4.8,
                'duration' => 12,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 23,
                'route_id' => 'corridor-hietasaari-coastal',
                'status' => Booking::CONFIRMED,
                'dispatch' => 'assigned',
                'payment_method' => 'pay_directly',
                'payment_status' => 'pending',
                'notes' => 'Wait by Kirkkokatu main entrance.',
                'tracking_token' => 'oulu-live-track-demo-02',
            ],
            [
                'code' => 'AH-2026-2003',
                'customer' => 'emilia',
                'from' => 'station',
                'to' => 'university',
                'day_offset' => 0,
                'time' => now()->addMinutes(15)->format('H:i:00'),
                'passengers' => 1,
                'luggage' => 1,
                'type' => 'ev',
                'driver' => 'DRV-106',
                'vehicle' => 'OUX-404',
                'distance' => 7.2,
                'duration' => 14,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 19,
                'route_id' => 'corridor-linnanmaa-main',
                'status' => Booking::CONFIRMED,
                'dispatch' => 'in_progress',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'pending',
                'notes' => 'Passenger picked up from VR platform exit.',
                'tracking_token' => 'oulu-live-track-demo-03',
            ],
            [
                'code' => 'AH-2026-2004',
                'customer' => 'sophie',
                'from' => 'radisson',
                'to' => 'koiteli',
                'day_offset' => 0,
                'time' => now()->addHours(4)->format('H:i:00'),
                'passengers' => 5,
                'luggage' => 3,
                'type' => 'minivan',
                'driver' => 'DRV-105',
                'vehicle' => 'OUX-303',
                'distance' => 27.1,
                'duration' => 35,
                'extra' => 6.50,
                'promo' => 'ARCTIC20',
                'risk' => 44,
                'route_id' => 'corridor-kiiminki-salted',
                'status' => Booking::CONFIRMED,
                'dispatch' => 'assigned',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'pending',
                'notes' => 'Evening northern lights excursion — warm blankets requested.',
            ],

            // --- 4 UPCOMING CONFIRMED / ASSIGNED TRIPS (Next 1–5 days) ---
            [
                'code' => 'AH-2026-2005',
                'customer' => 'claire',
                'from' => 'lapland_hotel',
                'to' => 'nallikari',
                'day_offset' => 1,
                'time' => '10:30:00',
                'passengers' => 4,
                'luggage' => 2,
                'type' => 'premium',
                'driver' => 'DRV-102',
                'vehicle' => 'OUX-202',
                'distance' => 11.2,
                'duration' => 24,
                'extra' => 0.00,
                'promo' => 'OULU15',
                'risk' => 28,
                'route_id' => 'corridor-tourist-loop',
                'status' => Booking::CONFIRMED,
                'dispatch' => 'assigned',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'pending',
                'notes' => 'Multi-stop Oulu highlights tour.',
                'itinerary' => [
                    ['name' => 'Lapland Hotels Oulu', 'dwell_min' => 0],
                    ['name' => 'Oulu Market Square', 'dwell_min' => 30],
                    ['name' => 'Tietomaa Science Centre', 'dwell_min' => 45],
                    ['name' => 'Nallikari Beach', 'dwell_min' => 40],
                ],
            ],
            [
                'code' => 'AH-2026-2006',
                'customer' => 'olli',
                'from' => 'station',
                'to' => 'airport',
                'day_offset' => 1,
                'time' => '14:15:00',
                'passengers' => 1,
                'luggage' => 2,
                'type' => 'standard',
                'driver' => 'DRV-101',
                'vehicle' => 'OUX-101',
                'distance' => 15.9,
                'duration' => 22,
                'extra' => 0.00,
                'promo' => 'AIRPORT10',
                'risk' => 25,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::CONFIRMED,
                'dispatch' => 'assigned',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'pending',
                'notes' => 'Business flight check-in.',
            ],
            [
                'code' => 'AH-2026-2007',
                'customer' => 'hannah',
                'from' => 'airport',
                'to' => 'market',
                'day_offset' => 2,
                'time' => '12:00:00',
                'passengers' => 2,
                'luggage' => 2,
                'type' => 'ev',
                'driver' => 'DRV-106',
                'vehicle' => 'OUX-404',
                'distance' => 15.5,
                'duration' => 21,
                'extra' => 4.00,
                'promo' => null,
                'risk' => 30,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::CONFIRMED,
                'dispatch' => 'assigned',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'pending',
                'notes' => 'Prefers electric vehicle.',
            ],
            [
                'code' => 'AH-2026-2008',
                'customer' => 'david',
                'from' => 'university',
                'to' => 'radisson',
                'day_offset' => 3,
                'time' => '17:30:00',
                'passengers' => 3,
                'luggage' => 1,
                'type' => 'premium',
                'driver' => 'DRV-102',
                'vehicle' => 'OUX-202',
                'distance' => 7.6,
                'duration' => 15,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 22,
                'route_id' => 'corridor-linnanmaa-main',
                'status' => Booking::CONFIRMED,
                'dispatch' => 'assigned',
                'payment_method' => 'invoice',
                'payment_status' => 'pending',
                'notes' => 'Keynote speakers transfer after symposium.',
            ],

            // --- 2 PENDING UNASSIGNED BOOKINGS (ready for Admin Dispatch Board) ---
            [
                'code' => 'AH-2026-2009',
                'customer' => 'markus',
                'from' => 'market',
                'to' => 'airport',
                'day_offset' => 1,
                'time' => '09:00:00',
                'passengers' => 2,
                'luggage' => 2,
                'type' => 'standard',
                'driver' => null,
                'vehicle' => null,
                'distance' => 15.6,
                'duration' => 22,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 34,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::PENDING,
                'dispatch' => 'unassigned',
                'payment_method' => 'pay_directly',
                'payment_status' => 'pending',
                'notes' => 'Child booster seat appreciated if available.',
            ],
            [
                'code' => 'AH-2026-2010',
                'customer' => 'lukas',
                'from' => 'radisson',
                'to' => 'koiteli',
                'day_offset' => 2,
                'time' => '20:00:00',
                'passengers' => 6,
                'luggage' => 4,
                'type' => 'minivan',
                'driver' => null,
                'vehicle' => null,
                'distance' => 27.1,
                'duration' => 36,
                'extra' => 6.50,
                'promo' => 'ARCTIC20',
                'risk' => 52,
                'route_id' => 'corridor-kiiminki-salted',
                'status' => Booking::PENDING,
                'dispatch' => 'unassigned',
                'payment_method' => 'card_in_vehicle',
                'payment_status' => 'pending',
                'notes' => 'Group of 6 tourists requesting minivan dispatch.',
            ],

            // --- 1 CANCELLATION REQUESTED & 1 CANCELLED ---
            [
                'code' => 'AH-2026-2011',
                'customer' => 'aino',
                'from' => 'cathedral',
                'to' => 'tietomaa',
                'day_offset' => 4,
                'time' => '11:00:00',
                'passengers' => 2,
                'luggage' => 0,
                'type' => 'standard',
                'driver' => null,
                'vehicle' => null,
                'distance' => 2.6,
                'duration' => 8,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 16,
                'route_id' => 'corridor-city-grid',
                'status' => Booking::CANCELLATION_REQUESTED,
                'dispatch' => 'unassigned',
                'payment_method' => 'pay_directly',
                'payment_status' => 'pending',
                'notes' => 'Schedule shifted by museum; requesting cancellation.',
            ],
            [
                'code' => 'AH-2026-2012',
                'customer' => 'emilia',
                'from' => 'airport',
                'to' => 'cathedral',
                'day_offset' => -3,
                'time' => '21:15:00',
                'passengers' => 1,
                'luggage' => 1,
                'type' => 'standard',
                'driver' => null,
                'vehicle' => null,
                'distance' => 15.2,
                'duration' => 20,
                'extra' => 0.00,
                'promo' => null,
                'risk' => 41,
                'route_id' => 'corridor-airport-highway',
                'status' => Booking::CANCELLED,
                'dispatch' => 'cancelled',
                'payment_method' => 'pay_directly',
                'payment_status' => 'pending',
                'notes' => 'Flight rescheduled to next morning.',
            ],
        ];

        $saved = [];
        $promoUsageCounts = [];

        foreach ($specs as $idx => $spec) {
            $customer = $customers[$spec['customer']];
            $from = $locations[$spec['from']];
            $to = $locations[$spec['to']];
            $vType = $vehicleTypes[$spec['type']];
            $driver = $spec['driver'] ? ($drivers[$spec['driver']] ?? null) : null;
            $vehicle = $spec['vehicle'] ? ($vehicles[$spec['vehicle']] ?? null) : null;
            $promo = $spec['promo'] ? ($promos[$spec['promo']] ?? null) : null;

            $baseFare = (float) $vType->base_fare;
            $distanceFare = round($spec['distance'] * (float) $vType->per_km_rate, 2);
            $timeFare = round($spec['duration'] * (float) $vType->per_minute_rate, 2);
            $extra = (float) $spec['extra'];
            $subtotal = round($baseFare + $distanceFare + $timeFare + $extra, 2);

            $discountAmount = 0.00;
            if ($promo) {
                $eval = app(PromoCodeService::class)->evaluate($promo->code, $subtotal);
                $discountAmount = $eval['valid'] ? (float) $eval['discount_amount'] : 0.00;
                if ($discountAmount > 0) {
                    $promoUsageCounts[$promo->code] = ($promoUsageCounts[$promo->code] ?? 0) + 1;
                }
            }
            $totalFare = max(0, round($subtotal - $discountAmount, 2));

            $bookingDate = today()->addDays($spec['day_offset']);
            $timestamp = $spec['day_offset'] < 0
                ? Carbon::parse($bookingDate->toDateString().' '.$spec['time'])->subHours(4)
                : now()->subHours(max(1, 12 - ($idx % 10)));

            $booking = Booking::updateOrCreate(
                ['booking_code' => $spec['code']],
                [
                    'invoice_number' => 'INV-2026-'.str_pad((string) (4001 + $idx), 6, '0', STR_PAD_LEFT),
                    'tracking_token' => $spec['tracking_token'] ?? 'ah-track-'.strtolower($spec['code']),
                    'customer_id' => $customer->id,
                    'pickup_address' => $from->name.', '.$from->address,
                    'pickup_lat' => $from->latitude,
                    'pickup_lng' => $from->longitude,
                    'destination_address' => $to->name.', '.$to->address,
                    'destination_lat' => $to->latitude,
                    'destination_lng' => $to->longitude,
                    'booking_date' => $bookingDate->toDateString(),
                    'booking_time' => $spec['time'],
                    'passengers' => $spec['passengers'],
                    'luggage_count' => $spec['luggage'],
                    'vehicle_type_id' => $vType->id,
                    'driver_id' => $driver?->id,
                    'vehicle_id' => $vehicle?->id,
                    'distance_km' => $spec['distance'],
                    'estimated_duration_minutes' => $spec['duration'],
                    'selected_route_id' => $spec['route_id'],
                    'estimated_risk_score' => $spec['risk'],
                    'multi_stop_itinerary' => $spec['itinerary'] ?? null,
                    'base_fare' => $baseFare,
                    'distance_fare' => $distanceFare,
                    'time_fare' => $timeFare,
                    'extra_charge' => $extra,
                    'promo_code_id' => $promo?->id,
                    'promo_code' => $promo?->code,
                    'discount_amount' => $discountAmount,
                    'total_fare' => $totalFare,
                    'status' => $spec['status'],
                    'dispatch_status' => $spec['dispatch'],
                    'dispatched_at' => $driver ? $timestamp->copy()->addMinutes(20) : null,
                    'customer_notes' => $spec['notes'],
                    'admin_notes' => $driver ? 'Assigned to '.$driver->name.' ('.$vehicle?->registration_number.').' : 'Awaiting dispatch review.',
                    'dispatch_notes' => $driver ? 'Winter studded tires verified before shift.' : null,
                    'payment_method' => $spec['payment_method'],
                    'payment_status' => $spec['payment_status'],
                    'paid_at' => $spec['payment_status'] === 'paid'
                        ? Carbon::parse($bookingDate->toDateString().' '.$spec['time'])->addMinutes($spec['duration'] + 5)
                        : null,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]
            );

            // Seed status history timeline once per booking
            if ($booking->statusHistories()->count() === 0) {
                BookingStatusHistory::create([
                    'booking_id' => $booking->id,
                    'status' => Booking::PENDING,
                    'changed_by' => $customer->id,
                    'notes' => 'Booking created online by '.$customer->name.'.',
                    'created_at' => $timestamp,
                ]);

                if ($driver) {
                    BookingStatusHistory::create([
                        'booking_id' => $booking->id,
                        'status' => Booking::CONFIRMED,
                        'changed_by' => $adminId,
                        'notes' => 'Confirmed & dispatched to '.$driver->name.' ('.$vehicle?->name.').',
                        'created_at' => $timestamp->copy()->addMinutes(20),
                    ]);
                }

                if ($spec['status'] === Booking::COMPLETED) {
                    BookingStatusHistory::create([
                        'booking_id' => $booking->id,
                        'status' => Booking::COMPLETED,
                        'changed_by' => $driver?->user_id ?? $adminId,
                        'notes' => 'Trip completed safely and receipt issued.',
                        'created_at' => Carbon::parse($bookingDate->toDateString().' '.$spec['time'])->addMinutes($spec['duration']),
                    ]);
                } elseif ($spec['status'] === Booking::CANCELLED) {
                    BookingStatusHistory::create([
                        'booking_id' => $booking->id,
                        'status' => Booking::CANCELLED,
                        'changed_by' => $adminId,
                        'notes' => 'Cancelled per customer flight reschedule notice.',
                        'created_at' => $timestamp->copy()->addHour(),
                    ]);
                }
            }

            $saved[$spec['code']] = $booking;
        }

        // Sync realistic used_count on promo codes
        foreach ($promoUsageCounts as $code => $count) {
            if (isset($promos[$code])) {
                $promos[$code]->update(['used_count' => max((int) $promos[$code]->used_count, $count)]);
            }
        }

        return $saved;
    }

    /**
     * @param  array<string, Booking>  $bookings
     */
    private function seedReviews(array $bookings): void
    {
        $reviewSpecs = [
            'AH-2026-1001' => [
                'rating' => 5,
                'comment' => 'Mikko waited right at Oulu Airport arrivals despite our 20-minute flight delay. Smooth, warm ride in -11°C snow.',
                'response' => 'Kiitos Lukas! Glad we could welcome you warmly to Oulu.',
            ],
            'AH-2026-1002' => [
                'rating' => 5,
                'comment' => 'Punctual morning pickup from the railway station straight to Linnanmaa campus.',
                'response' => 'Thank you Emilia — see you on your next Oulu trip!',
            ],
            'AH-2026-1003' => [
                'rating' => 5,
                'comment' => 'Amazing Aurora tour out to Koitelinkoski! Eero knew the safest plowed road and helped carry our camera tripods.',
                'response' => 'So happy you caught the Northern Lights at Koitelinkoski, Kenji!',
            ],
            'AH-2026-1004' => [
                'rating' => 5,
                'comment' => 'Loved the quiet Volvo EV out to Nallikari Lighthouse. Super clean cabin and transparent pricing.',
                'response' => null,
            ],
            'AH-2026-1005' => [
                'rating' => 4,
                'comment' => 'Plenty of room in the Caravelle for all our ski bags. Slight traffic near Limingantulli, otherwise flawless.',
                'response' => 'Thanks Sophie! We appreciate the feedback and hope you enjoyed Oulu.',
            ],
            'AH-2026-1006' => [
                'rating' => 5,
                'comment' => 'Early 06:15 airport transfer was right on time and the VAT invoice was ready immediately for university reimbursement.',
                'response' => null,
            ],
            'AH-2026-1008' => [
                'rating' => 5,
                'comment' => 'Made my VR InterCity train connection with 15 minutes to spare. Best airport taxi service in Oulu.',
                'response' => 'Happy to keep your connections stress-free, Olli!',
            ],
            'AH-2026-1010' => [
                'rating' => 4,
                'comment' => 'Comfortable Mercedes E-Class and friendly driver who gave great restaurant recommendations near Kauppatori.',
                'response' => null,
            ],
        ];

        foreach ($reviewSpecs as $code => $spec) {
            $booking = $bookings[$code] ?? null;
            if (! $booking) {
                continue;
            }
            Review::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'customer_id' => $booking->customer_id,
                    'rating' => $spec['rating'],
                    'comment' => $spec['comment'],
                    'status' => 'visible',
                    'admin_response' => $spec['response'],
                    'admin_responded_at' => $spec['response'] ? now()->subDays(1) : null,
                ]
            );
        }
    }

    /**
     * @param  array<string, Booking>  $bookings
     * @param  array<string, User>  $customers
     * @param  array<string, Location>  $locations
     */
    private function seedRouteRiskPredictions(array $bookings, array $customers, array $locations): void
    {
        if (RouteRiskPrediction::count() >= 10) {
            return;
        }

        $entries = [
            ['booking' => 'AH-2026-1001', 'from' => 'airport', 'to' => 'radisson', 'window' => 'morning_peak', 'pref' => 'safest', 'risk' => 24, 'temp' => -9, 'cond' => 'Light snow · Salted highway', 'days_ago' => 25],
            ['booking' => 'AH-2026-1003', 'from' => 'lapland_hotel', 'to' => 'koiteli', 'window' => 'night_frost', 'pref' => 'safest', 'risk' => 46, 'temp' => -14, 'cond' => 'Packed snow · Rural black-ice risk', 'days_ago' => 19],
            ['booking' => 'AH-2026-1004', 'from' => 'cathedral', 'to' => 'nallikari', 'window' => 'midday', 'pref' => 'balanced', 'risk' => 22, 'temp' => -5, 'cond' => 'Clear coastal wind', 'days_ago' => 16],
            ['booking' => 'AH-2026-1005', 'from' => 'airport', 'to' => 'lapland_hotel', 'window' => 'evening_peak', 'pref' => 'safest', 'risk' => 31, 'temp' => -7, 'cond' => 'Moderate snowfall', 'days_ago' => 13],
            ['booking' => 'AH-2026-1006', 'from' => 'university', 'to' => 'airport', 'window' => 'morning_peak', 'pref' => 'fastest', 'risk' => 29, 'temp' => -11, 'cond' => 'Dry frost · Plowed VT4', 'days_ago' => 10],
            ['booking' => 'AH-2026-1008', 'from' => 'airport', 'to' => 'station', 'window' => 'evening_peak', 'pref' => 'balanced', 'risk' => 38, 'temp' => -4, 'cond' => 'Wet slush near bridges', 'days_ago' => 6],
            ['booking' => 'AH-2026-1010', 'from' => 'airport', 'to' => 'university', 'window' => 'midday', 'pref' => 'safest', 'risk' => 33, 'temp' => -6, 'cond' => 'Light flurries', 'days_ago' => 4],
            ['booking' => 'AH-2026-1011', 'from' => 'radisson', 'to' => 'koiteli', 'window' => 'midday', 'pref' => 'safest', 'risk' => 58, 'temp' => -12, 'cond' => 'Drifting snow on Kiiminki road', 'days_ago' => 2],
            ['booking' => 'AH-2026-2001', 'from' => 'airport', 'to' => 'radisson', 'window' => 'now', 'pref' => 'safest', 'risk' => 27, 'temp' => -8, 'cond' => 'Freshly gritted Oulunsalo corridor', 'days_ago' => 0],
            ['booking' => 'AH-2026-2010', 'from' => 'radisson', 'to' => 'koiteli', 'window' => 'night_frost', 'pref' => 'safest', 'risk' => 52, 'temp' => -15, 'cond' => 'Freezing fog near river valley', 'days_ago' => 0],
        ];

        foreach ($entries as $item) {
            $booking = $bookings[$item['booking']] ?? null;
            $from = $locations[$item['from']];
            $to = $locations[$item['to']];
            $ts = now()->subDays($item['days_ago']);

            RouteRiskPrediction::create([
                'booking_id' => $booking?->id,
                'requested_by' => $booking?->customer_id ?? $customers['aino']->id,
                'origin_name' => $from->name,
                'origin_lat' => $from->latitude,
                'origin_lng' => $from->longitude,
                'destination_name' => $to->name,
                'destination_lat' => $to->latitude,
                'destination_lng' => $to->longitude,
                'time_window' => $item['window'],
                'preference' => $item['pref'],
                'source' => 'fallback',
                'model_version' => config('phase2.ml_risk.model_version', 'oulu-winter-v1'),
                'recommended_route_id' => $booking?->selected_route_id ?? 'corridor-safest',
                'recommended_risk_score' => $item['risk'],
                'routes_count' => 3,
                'latency_ms' => 42 + ($item['risk'] % 35),
                'weather_context' => [
                    'temperature_c' => $item['temp'],
                    'condition' => $item['cond'],
                    'surface' => $item['risk'] >= 45 ? 'packed_snow_icy' : 'salted_asphalt',
                ],
                'routes_payload' => [
                    ['id' => 'safest', 'risk_score' => $item['risk'], 'tier' => $item['risk'] < 35 ? 'low' : ($item['risk'] < 65 ? 'moderate' : 'high')],
                    ['id' => 'balanced', 'risk_score' => min(95, $item['risk'] + 9), 'tier' => 'moderate'],
                    ['id' => 'fastest', 'risk_score' => min(98, $item['risk'] + 17), 'tier' => $item['risk'] + 17 >= 65 ? 'high' : 'moderate'],
                ],
                'created_at' => $ts,
                'updated_at' => $ts,
            ]);
        }
    }

    private function seedContactSubmissions(): void
    {
        // Clean up any legacy non-canonical topic if previously seeded
        ContactSubmission::where('topic', 'Group Transfer Quote')->delete();

        $submissions = [
            [
                'email' => 'sarah.muller@nordictravel.de',
                'name' => 'Sarah Müller',
                'phone' => '+49 151 229 8841',
                'topic' => 'booking',
                'message' => 'Hello Arctic Hero team, we are bringing 12 winter photographers to Oulu Airport on Jan 18. Can you arrange two minivans with luggage space for camera cases?',
                'status' => ContactSubmission::NEW,
                'email_status' => 'sent',
                'email_sent_at' => now()->subHours(3),
                'read_at' => null,
            ],
            [
                'email' => 'jussi.heino@oulu6g.fi',
                'name' => 'Jussi Heino',
                'phone' => '+358 40 551 0920',
                'topic' => 'service',
                'message' => 'We host visiting researchers at the University of Oulu throughout the year and would like to set up direct VAT invoicing for airport transfers.',
                'status' => ContactSubmission::NEW,
                'email_status' => 'sent',
                'email_sent_at' => now()->subHours(9),
                'read_at' => null,
            ],
            [
                'email' => 'elena.rossi@example.it',
                'name' => 'Elena Rossi',
                'phone' => '+39 347 812 5509',
                'topic' => 'booking',
                'message' => 'Can we book a 3-hour round trip from Radisson Blu to Koitelinkoski and Nallikari with wait time for aurora photos?',
                'status' => ContactSubmission::READ,
                'email_status' => 'sent',
                'email_sent_at' => now()->subDays(2),
                'read_at' => now()->subDays(1),
            ],
            [
                'email' => 'tom.harrison@example.co.uk',
                'name' => 'Tom Harrison',
                'phone' => '+44 7911 123456',
                'topic' => 'vehicle',
                'message' => 'Does your Minivan accommodate a foldable stroller and one toddler car seat for our transfer from Oulu Railway Station?',
                'status' => ContactSubmission::READ,
                'email_status' => 'sent',
                'email_sent_at' => now()->subDays(4),
                'read_at' => now()->subDays(3),
            ],
            [
                'email' => 'aino.korhonen@example.com',
                'name' => 'Aino Korhonen',
                'phone' => '+358 44 555 1200',
                'topic' => 'other',
                'message' => 'I think I left my blue wool scarf in Aurora 04 after our ride to Nallikari yesterday. Thank you so much for checking!',
                'status' => ContactSubmission::CLOSED,
                'email_status' => 'sent',
                'email_sent_at' => now()->subDays(7),
                'read_at' => now()->subDays(6),
            ],
        ];

        foreach ($submissions as $item) {
            ContactSubmission::firstOrCreate(
                ['email' => $item['email'], 'topic' => $item['topic']],
                $item
            );
        }
    }

    /**
     * @param  array<string, User>  $customers
     * @param  array<string, Booking>  $bookings
     */
    private function seedNotificationsAndPreferences(array $customers, array $bookings): void
    {
        foreach ($customers as $customer) {
            NotificationPreference::forUser($customer);
        }

        $aino = $customers['aino'];
        $liveBooking = $bookings['AH-2026-2001'] ?? null;
        $completedBooking = $bookings['AH-2026-1011'] ?? null;

        if (! $liveBooking) {
            return;
        }

        // Insert database notifications directly without sending live mail
        $existingCount = DB::table('notifications')
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $aino->id)
            ->count();

        if ($existingCount === 0) {
            $alerts = [
                [
                    'title' => 'Driver Mikko Virtanen is en route',
                    'body' => 'Aurora 01 (OUX-101 · White Toyota Corolla Hybrid) is heading to Oulu Airport for booking AH-2026-2001. Follow your live ETA online.',
                    'category' => 'dispatch',
                    'booking_id' => $liveBooking->id,
                    'booking_code' => $liveBooking->booking_code,
                    'action_url' => url('/track/'.$liveBooking->tracking_token),
                    'action_label' => 'Open live trip tracker',
                    'read_at' => null,
                    'created_at' => now()->subMinutes(12),
                ],
                [
                    'title' => 'Winter route safety advisory · Oulunsalo corridor',
                    'body' => 'Low winter risk score (27/100) confirmed for your airport transfer via the freshly gritted Oulunsalo highway.',
                    'category' => 'safety',
                    'booking_id' => $liveBooking->id,
                    'booking_code' => $liveBooking->booking_code,
                    'action_url' => url('/safe-routing'),
                    'action_label' => 'View safe-routing map',
                    'read_at' => null,
                    'created_at' => now()->subMinutes(45),
                ],
                [
                    'title' => '1-hour pickup reminder · AH-2026-2001',
                    'body' => 'Your Arctic Hero transfer from Oulu Airport to Radisson Blu Hotel Oulu departs shortly. Promo code OULU15 applied.',
                    'category' => 'reminder',
                    'booking_id' => $liveBooking->id,
                    'booking_code' => $liveBooking->booking_code,
                    'reminder_window' => '1h',
                    'action_url' => url('/bookings/'.$liveBooking->id),
                    'action_label' => 'View booking',
                    'read_at' => now()->subMinutes(30),
                    'created_at' => now()->subHour(),
                ],
                [
                    'title' => 'Receipt ready for AH-2026-1011',
                    'body' => 'Your printable VAT invoice ('.$completedBooking?->invoice_number.') for the Koitelinkoski trip is ready to download.',
                    'category' => 'receipt',
                    'booking_id' => $completedBooking?->id,
                    'booking_code' => $completedBooking?->booking_code,
                    'action_url' => $completedBooking ? url('/bookings/'.$completedBooking->id.'/receipt') : url('/dashboard'),
                    'action_label' => 'View receipt',
                    'read_at' => now()->subDays(1),
                    'created_at' => now()->subDays(2),
                ],
            ];

            foreach ($alerts as $alert) {
                $readAt = $alert['read_at'];
                $createdAt = $alert['created_at'];
                unset($alert['read_at'], $alert['created_at']);

                DB::table('notifications')->insert([
                    'id' => (string) Str::uuid(),
                    'type' => CustomerRideAlert::class,
                    'notifiable_type' => User::class,
                    'notifiable_id' => $aino->id,
                    'data' => json_encode($alert, JSON_UNESCAPED_UNICODE),
                    'read_at' => $readAt,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);
            }
        }
    }
}
