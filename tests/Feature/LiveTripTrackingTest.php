<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveTripTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_live_tracker_and_polling_api_reflect_stages_without_leaking_pii(): void
    {
        $customer = User::factory()->create([
            'name' => 'Secret Passenger',
            'email' => 'private-customer@example.test',
            'phone' => '+358 40 999 8877',
            'role' => 'customer',
            'status' => 'active',
        ]);

        $type = VehicleType::create([
            'name' => 'Executive EV',
            'description' => 'Quiet AWD EV',
            'passenger_capacity' => 4,
            'luggage_capacity' => 4,
            'base_fare' => 9.50,
            'per_km_rate' => 2.10,
            'per_minute_rate' => 0.45,
        ]);

        $vehicle = Vehicle::create([
            'vehicle_type_id' => $type->id,
            'name' => 'Aurora Electric 02',
            'brand' => 'Skoda',
            'model' => 'Enyaq',
            'registration_number' => 'EV-202',
            'status' => 'active',
        ]);

        $driver = Driver::create([
            'code' => 'DRV-950',
            'name' => 'Aino Makinen',
            'email' => 'aino.track@arctichero.fi',
            'phone' => '+358 50 111 2222',
            'license_number' => 'FI-950',
            'license_expires_at' => today()->addYear(),
            'rating' => 4.95,
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        $booking = Booking::create([
            'booking_code' => 'AH-TRK-001',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $type->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'pickup_address' => 'Oulu Market Square',
            'destination_address' => 'Oulu Airport (OUL)',
            'booking_date' => today()->toDateString(),
            'booking_time' => '12:00:00',
            'passengers' => 2,
            'luggage_count' => 2,
            'base_fare' => 9.50,
            'distance_fare' => 30.00,
            'time_fare' => 5.50,
            'total_fare' => 45.00,
            'status' => Booking::CONFIRMED,
            'dispatch_status' => 'en_route',
            'admin_notes' => 'TOP_SECRET_INTERNAL_NOTE',
        ]);

        $this->assertNotEmpty($booking->tracking_token);

        // Public page accessible without login and hides private PII
        $page = $this->get(route('track.show', $booking->tracking_token))
            ->assertOk()
            ->assertSeeText('AH-TRK-001')
            ->assertSeeText('LIVE TRIP TRACKER')
            ->assertDontSee('private-customer@example.test', false)
            ->assertDontSee('+358 40 999 8877', false)
            ->assertDontSee('TOP_SECRET_INTERNAL_NOTE', false);

        // Polling JSON API returns live stage and only driver first name
        $this->getJson(route('api.track.status', $booking->tracking_token))
            ->assertOk()
            ->assertJsonPath('data.stage', 'en_route')
            ->assertJsonPath('data.stage_index', 2)
            ->assertJsonPath('data.driver.first_name', 'Aino')
            ->assertJsonPath('data.vehicle.registration', 'EV-202');

        // Advance to arrived and verify JSON reflects live update
        $booking->update(['dispatch_status' => 'arrived']);
        $this->getJson(route('api.track.status', $booking->tracking_token))
            ->assertOk()
            ->assertJsonPath('data.stage', 'arrived')
            ->assertJsonPath('data.stage_index', 3);

        // Unknown token returns 404
        $this->get(route('track.show', 'invalid-token-does-not-exist'))->assertNotFound();
        $this->getJson(route('api.track.status', 'invalid-token-does-not-exist'))->assertNotFound();
    }
}
