<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleAssignment;
use App\Models\VehicleType;
use App\Notifications\CustomerRideAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_portal_enforces_driver_role_and_redirects_from_dashboard(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $driverUser = User::factory()->create(['role' => 'driver', 'status' => 'active']);

        $this->get(route('driver.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($customer)->get(route('driver.dashboard'))->assertForbidden();

        $this->actingAs($driverUser)
            ->get(route('dashboard'))
            ->assertRedirect(route('driver.dashboard'));

        $this->actingAs($driverUser)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSeeText('Driver profile not linked');
    }

    public function test_driver_can_view_assigned_rides_progress_trip_status_and_notify_customer(): void
    {
        $driverUser = User::factory()->create([
            'name' => 'Mikko Portal',
            'email' => 'mikko.portal@arctichero.fi',
            'role' => 'driver',
            'status' => 'active',
        ]);
        $otherDriverUser = User::factory()->create(['role' => 'driver', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        NotificationPreference::forUser($customer)->update(['preferred_channel' => 'in_app_only']);

        $type = VehicleType::create([
            'name' => 'Standard Taxi',
            'description' => 'City',
            'passenger_capacity' => 4,
            'luggage_capacity' => 3,
            'base_fare' => 6.50,
            'per_km_rate' => 1.85,
            'per_minute_rate' => 0.35,
        ]);

        $vehicle = Vehicle::create([
            'vehicle_type_id' => $type->id,
            'name' => 'Arctic Sedan 09',
            'registration_number' => 'OUL-909',
            'status' => 'active',
        ]);

        $driver = Driver::create([
            'user_id' => $driverUser->id,
            'code' => 'DRV-901',
            'name' => 'Mikko Portal',
            'email' => 'mikko.portal@arctichero.fi',
            'phone' => '+358 40 901 1111',
            'license_number' => 'FI-901',
            'license_expires_at' => today()->addYear(),
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        Driver::create([
            'user_id' => $otherDriverUser->id,
            'code' => 'DRV-902',
            'name' => 'Other Driver',
            'email' => $otherDriverUser->email,
            'phone' => '+358 40 902 1111',
            'license_number' => 'FI-902',
            'license_expires_at' => today()->addYear(),
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        VehicleAssignment::create([
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'shift_window' => 'Day (10:00–18:00)',
            'is_active' => true,
        ]);

        $booking = Booking::create([
            'booking_code' => 'AH-DRV-555',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $type->id,
            'driver_id' => $driver->id,
            'vehicle_id' => $vehicle->id,
            'pickup_address' => 'Oulu Market Square',
            'destination_address' => 'Oulu Airport',
            'booking_date' => today()->toDateString(),
            'booking_time' => '14:30:00',
            'passengers' => 2,
            'luggage_count' => 2,
            'base_fare' => 6.50,
            'distance_fare' => 28.00,
            'time_fare' => 5.00,
            'total_fare' => 39.50,
            'status' => Booking::CONFIRMED,
            'dispatch_status' => 'dispatched',
        ]);

        // Driver sees assigned vehicle and today's ride
        $this->actingAs($driverUser)
            ->get(route('driver.dashboard'))
            ->assertOk()
            ->assertSeeText('Arctic Sedan 09')
            ->assertSeeText('AH-DRV-555');

        // Another driver cannot update someone else's ride
        $this->actingAs($otherDriverUser)
            ->patch(route('driver.trips.status', $booking), ['dispatch_status' => 'en_route'])
            ->assertForbidden();

        // Driver progresses Dispatched -> En route -> Arrived -> Completed
        foreach (['en_route', 'arrived', 'completed'] as $stage) {
            $this->actingAs($driverUser)
                ->patch(route('driver.trips.status', $booking), ['dispatch_status' => $stage])
                ->assertRedirect(route('driver.dashboard'))
                ->assertSessionHas('success');

            $this->assertSame($stage, $booking->fresh()->dispatch_status);
        }

        $this->assertSame(Booking::COMPLETED, $booking->fresh()->status);
        $this->assertSame(3, $booking->statusHistories()->count());
        $this->assertSame(3, $customer->fresh()->notifications()->where('type', CustomerRideAlert::class)->count());

        // Driver updates own shift availability
        $this->actingAs($driverUser)
            ->patch(route('driver.availability.update'), ['status' => Driver::STATUS_OFF_DUTY])
            ->assertRedirect(route('driver.dashboard'));

        $this->assertSame(Driver::STATUS_OFF_DUTY, $driver->fresh()->status);
    }
}
