<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Location;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Database\Seeders\Phase2Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase2FrontendModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_phase2_routes_enforce_admin_authorization(): void
    {
        $this->seed(Phase2Seeder::class);
        $driverId = \App\Models\Driver::query()->value('id');
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $adminRoutes = [
            route('admin.drivers.index'),
            route('admin.drivers.create'),
            route('admin.drivers.show', $driverId),
            route('admin.drivers.edit', $driverId),
            route('admin.fleet.assignments'),
            route('admin.dispatch.index'),
            route('admin.analytics.index'),
        ];

        foreach ($adminRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        foreach ($adminRoutes as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
    }

    public function test_admin_can_browse_filter_and_validate_driver_management_ui(): void
    {
        $this->seed(Phase2Seeder::class);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $firstDriverId = \App\Models\Driver::where('code', 'DRV-101')->value('id');

        $this->actingAs($admin)
            ->get(route('admin.drivers.index'))
            ->assertOk()
            ->assertSeeText('Driver management')
            ->assertSeeText('Mikko Virtanen')
            ->assertSeeText('Compliance action needed');

        $this->actingAs($admin)
            ->get(route('admin.drivers.index', ['compliance' => 'expired']))
            ->assertOk()
            ->assertSeeText('Juha Laine')
            ->assertDontSeeText('Sanna Korhonen');

        $this->actingAs($admin)
            ->get(route('admin.drivers.show', $firstDriverId))
            ->assertOk()
            ->assertSeeText('Driver document vault')
            ->assertSeeText('Taxi Driver Permit');

        $this->actingAs($admin)
            ->get(route('admin.drivers.show', 999))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.drivers.create'))
            ->assertOk()
            ->assertSeeText('Add a driver');

        $this->actingAs($admin)
            ->post(route('admin.drivers.store'), [
                'name' => 'Pekka Koskinen',
                'code' => 'DRV-109',
                'email' => 'pekka@arctichero.fi',
                'phone' => '+358 40 998 1122',
                'license_number' => 'FI-OUL-99100',
                'license_expires_at' => '2028-12-31',
                'status' => 'available',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($admin)
            ->get(route('admin.drivers.edit', $firstDriverId))
            ->assertOk()
            ->assertSeeText('Edit Mikko Virtanen');
    }

    public function test_admin_vehicle_assignment_workbench_renders_with_live_and_sample_fleet(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        // Works with empty DB via sample fleet
        $this->actingAs($admin)
            ->get(route('admin.fleet.assignments'))
            ->assertOk()
            ->assertSeeText('Vehicle assignments')
            ->assertSeeText('Driver-vehicle assignments')
            ->assertSeeText('Maintenance schedule');

        // Also enriches live Vehicle records seamlessly
        $type = VehicleType::create([
            'name' => 'Arctic Executive',
            'description' => 'AWD winter sedan',
            'passenger_capacity' => 4,
            'luggage_capacity' => 4,
            'base_fare' => 9.50,
            'per_km_rate' => 2.10,
            'per_minute_rate' => 0.45,
        ]);

        Vehicle::create([
            'vehicle_type_id' => $type->id,
            'name' => 'Lapland Star 08',
            'brand' => 'Volvo',
            'model' => 'V90 AWD',
            'registration_number' => 'OUL-808',
            'status' => 'active',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.fleet.assignments'))
            ->assertOk()
            ->assertSee('Lapland Star 08', false)
            ->assertSee('OUL-808', false);
    }

    public function test_admin_dispatch_dashboard_and_analytics_render_cleanly(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $type = VehicleType::create([
            'name' => 'Standard Taxi',
            'description' => 'City taxi',
            'passenger_capacity' => 4,
            'luggage_capacity' => 3,
            'base_fare' => 6.50,
            'per_km_rate' => 1.85,
            'per_minute_rate' => 0.35,
        ]);

        Booking::create([
            'booking_code' => 'AH-LIVE-777',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $type->id,
            'pickup_address' => 'Oulu Market Square',
            'destination_address' => 'Oulu Airport (OUL)',
            'booking_date' => today()->toDateString(),
            'booking_time' => '11:30:00',
            'passengers' => 2,
            'luggage_count' => 2,
            'distance_km' => 15.2,
            'estimated_duration_minutes' => 26,
            'base_fare' => 6.50,
            'distance_fare' => 28.12,
            'time_fare' => 5.25,
            'extra_charge' => 0,
            'total_fare' => 39.87,
            'customer_notes' => 'Flight AY432 arrival',
            'status' => Booking::PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dispatch.index'))
            ->assertOk()
            ->assertSeeText('Booking calendar')
            ->assertSee('AH-LIVE-777', false);

        $this->actingAs($admin)
            ->get(route('admin.analytics.index'))
            ->assertOk()
            ->assertSeeText('Analytics dashboard')
            ->assertSeeText('Revenue & booking volume over time')
            ->assertSeeText('ML route risk distribution');
    }

    public function test_public_safe_routing_and_tourist_journey_planner_render(): void
    {
        $this->get(route('safe-routing.index'))
            ->assertOk()
            ->assertSeeText('Safe-Routing Map')
            ->assertSeeText('Route comparison')
            ->assertSeeText('do not guarantee the personal safety of any passenger');

        $this->get(route('journey-planner.index'))
            ->assertOk()
            ->assertSeeText('Tourist Journey Planner')
            ->assertSeeText('Ordered stops')
            ->assertSeeText('Estimated multi-stop charter');
    }

    public function test_customer_notification_center_and_booking_handoff_improvements_work(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));

        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $this->actingAs($customer)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSeeText('Notification center')
            ->assertSeeText('Save notification preferences');

        Location::create([
            'name' => 'Oulu Market Square',
            'address' => 'Kauppatori, 90100 Oulu',
            'category' => 'landmark',
            'latitude' => 65.0136,
            'longitude' => 25.4648,
            'status' => 'active',
        ]);

        $this->get(route('booking.create', [
            'pickup_address' => 'Kauppatori, 90100 Oulu',
            'destination_address' => 'Lentokentäntie 720, 90410 Oulu',
            'safe_route' => 'route-safe',
            'itinerary' => '1. Market Square -> 2. Nallikari Lighthouse',
        ]))
            ->assertOk()
            ->assertSeeText('Multi-stop itinerary attached')
            ->assertSeeText('Quick Oulu stops')
            ->assertSee('Preferred safe-routing corridor: Route Safe', false)
            ->assertSee('Multi-stop tourist itinerary: 1. Market Square', false);
    }
}
