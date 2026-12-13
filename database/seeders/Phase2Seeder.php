<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleMaintenanceLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class Phase2Seeder extends Seeder
{
    public function run(): void
    {
        $drivers = [
            [
                'code' => 'DRV-101',
                'name' => 'Mikko Virtanen',
                'email' => 'mikko.virtanen@arctichero.fi',
                'phone' => '+358 40 512 8801',
                'license_number' => 'FI-OUL-88412',
                'license_expires_at' => '2028-06-15',
                'status' => Driver::STATUS_ON_DUTY,
                'shift_zone' => 'Oulu Airport & City Centre',
                'languages' => 'Finnish, English, Swedish',
                'emergency_contact' => 'Tiina Virtanen · +358 40 512 8899',
                'rating' => 4.90,
                'on_time_rate' => 98,
                'joined_at' => '2025-03-14',
                'notes' => 'Winter ice-driving specialist; preferred for VIP airport transfers.',
                'documents' => [
                    ['document_type' => 'Taxi Driver Permit', 'document_number' => 'TDP-9021', 'issued_at' => '2023-06-15', 'expires_at' => '2028-06-15', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'mikko-tdp-9021.pdf'],
                    ['document_type' => 'Winter Driving Certificate', 'document_number' => 'WDC-4410', 'issued_at' => '2025-11-30', 'expires_at' => '2027-11-30', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'mikko-winter-cert.pdf'],
                    ['document_type' => 'Medical Clearance', 'document_number' => 'MED-3319', 'issued_at' => '2025-01-12', 'expires_at' => today()->addDays(25)->toDateString(), 'status' => DriverDocument::STATUS_EXPIRING_SOON, 'file_name' => 'mikko-medical.pdf'],
                ],
            ],
            [
                'code' => 'DRV-102',
                'name' => 'Sanna Korhonen',
                'email' => 'sanna.korhonen@arctichero.fi',
                'phone' => '+358 40 734 2219',
                'license_number' => 'FI-OUL-73920',
                'license_expires_at' => '2027-09-01',
                'status' => Driver::STATUS_AVAILABLE,
                'shift_zone' => 'Coastal Tours & Nallikari',
                'languages' => 'Finnish, English, German',
                'emergency_contact' => 'Pekka Korhonen · +358 40 734 2200',
                'rating' => 4.80,
                'on_time_rate' => 97,
                'joined_at' => '2025-05-02',
                'notes' => 'Multi-stop tourist itinerary guide; 8-passenger van certified.',
                'documents' => [
                    ['document_type' => 'Taxi Driver Permit', 'document_number' => 'TDP-8814', 'issued_at' => '2024-09-01', 'expires_at' => '2027-09-01', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'sanna-tdp-8814.pdf'],
                    ['document_type' => 'First Aid & Tourist Safety', 'document_number' => 'FAS-1192', 'issued_at' => '2025-08-20', 'expires_at' => '2027-08-20', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'sanna-first-aid.pdf'],
                ],
            ],
            [
                'code' => 'DRV-103',
                'name' => 'Juha Laine',
                'email' => 'juha.laine@arctichero.fi',
                'phone' => '+358 44 902 1140',
                'license_number' => 'FI-OUL-61205',
                'license_expires_at' => today()->subDays(10)->toDateString(),
                'status' => Driver::STATUS_INACTIVE,
                'shift_zone' => 'Oulu South & Kempele',
                'languages' => 'Finnish, English',
                'emergency_contact' => 'Katri Laine · +358 44 902 1101',
                'rating' => 4.70,
                'on_time_rate' => 94,
                'joined_at' => '2025-08-19',
                'notes' => 'Paused pending Taxi Driver Permit renewal.',
                'documents' => [
                    ['document_type' => 'Taxi Driver Permit', 'document_number' => 'TDP-6012', 'issued_at' => '2021-12-01', 'expires_at' => today()->subDays(10)->toDateString(), 'status' => DriverDocument::STATUS_EXPIRED, 'file_name' => 'juha-tdp-6012.pdf'],
                    ['document_type' => 'Background Check', 'document_number' => 'BGC-2019', 'issued_at' => '2025-05-01', 'expires_at' => '2027-05-01', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'juha-background.pdf'],
                ],
            ],
            [
                'code' => 'DRV-104',
                'name' => 'Aino Mäkinen',
                'email' => 'aino.makinen@arctichero.fi',
                'phone' => '+358 50 441 7762',
                'license_number' => 'FI-OUL-94501',
                'license_expires_at' => '2029-02-10',
                'status' => Driver::STATUS_OFF_DUTY,
                'shift_zone' => 'City Centre & University',
                'languages' => 'Finnish, English, French',
                'emergency_contact' => 'Olli Mäkinen · +358 50 441 7700',
                'rating' => 5.00,
                'on_time_rate' => 99,
                'joined_at' => '2025-06-11',
                'notes' => 'Zero-emission EV fleet operator.',
                'documents' => [
                    ['document_type' => 'Taxi Driver Permit', 'document_number' => 'TDP-9450', 'issued_at' => '2024-02-10', 'expires_at' => '2029-02-10', 'status' => DriverDocument::STATUS_VERIFIED, 'file_name' => 'aino-tdp-9450.pdf'],
                ],
            ],
        ];

        $savedDrivers = [];
        foreach ($drivers as $item) {
            $docs = $item['documents'];
            unset($item['documents']);

            $driver = Driver::updateOrCreate(['code' => $item['code']], $item);
            if ($driver->code === 'DRV-101' && $driver->user_id === null) {
                $driverUser = User::firstOrCreate(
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
                $driver->update(['user_id' => $driverUser->id]);
            }
            foreach ($docs as $doc) {
                DriverDocument::updateOrCreate(
                    ['driver_id' => $driver->id, 'document_number' => $doc['document_number']],
                    $doc
                );
            }
            $savedDrivers[] = $driver;
        }

        $vehicles = Vehicle::query()->orderBy('id')->take(3)->get();
        foreach ($vehicles as $idx => $vehicle) {
            $vehicle->update([
                'odometer_km' => $vehicle->odometer_km ?: (42000 + $idx * 14500),
                'next_service_km' => $vehicle->next_service_km ?: (50000 + $idx * 15000),
                'next_service_date' => $vehicle->next_service_date ?: today()->addDays(20 + $idx * 15),
                'winter_tires' => $vehicle->winter_tires ?: 'Studded Nokian Hakkapeliitta 10',
            ]);

            $driver = $savedDrivers[$idx] ?? null;
            if ($driver && $driver->isDispatchEligible() && $vehicle->status === 'active') {
                VehicleAssignment::firstOrCreate(
                    ['vehicle_id' => $vehicle->id, 'is_active' => true],
                    [
                        'driver_id' => $driver->id,
                        'shift_window' => config('phase2.dispatch.shift_windows')[$idx % 4],
                        'starts_at' => now(),
                    ]
                );
            }

            if ($idx === 0) {
                VehicleMaintenanceLog::firstOrCreate(
                    ['vehicle_id' => $vehicle->id, 'service_type' => '50,000 km Winter Stud & Brake Check'],
                    [
                        'priority' => 'moderate',
                        'scheduled_date' => today()->addDays(6),
                        'workshop' => 'Oulu AutoHuolto Limingantulli',
                        'odometer_km' => $vehicle->odometer_km,
                        'estimated_cost' => 360.00,
                        'status' => VehicleMaintenanceLog::STATUS_SCHEDULED,
                        'notes' => 'Pre-holiday winter safety inspection.',
                    ]
                );
            }
        }
        PromoCode::updateOrCreate(
            ['code' => 'OULU15'],
            [
                'title' => 'Oulu Winter Tourist 15% Off',
                'discount_type' => PromoCode::TYPE_PERCENTAGE,
                'discount_value' => 15.00,
                'min_fare' => 15.00,
                'max_discount' => 25.00,
                'usage_limit' => 200,
                'expires_at' => today()->addMonths(6),
                'is_active' => true,
            ]
        );

        PromoCode::updateOrCreate(
            ['code' => 'AIRPORT10'],
            [
                'title' => 'Oulu Airport Transfer €10 Voucher',
                'discount_type' => PromoCode::TYPE_FIXED,
                'discount_value' => 10.00,
                'min_fare' => 30.00,
                'usage_limit' => 150,
                'expires_at' => today()->addMonths(6),
                'is_active' => true,
            ]
        );
    }
}
