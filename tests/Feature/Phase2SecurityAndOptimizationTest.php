<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase2SecurityAndOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_http_security_headers_are_applied_to_web_and_api_responses(): void
    {
        $response = $this->get(route('safe-routing.index'))->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');
    }

    public function test_suspended_customers_cannot_access_phase2_notification_routes_or_apis(): void
    {
        $inactive = User::factory()->create(['role' => 'customer', 'status' => 'inactive']);

        $this->actingAs($inactive)
            ->get(route('notifications.index'))
            ->assertRedirect(route('login'));

        $this->actingAs($inactive)
            ->getJson(route('api.notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_all_admin_phase2_json_apis_block_guests_and_non_admin_users(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $adminApiEndpoints = [
            route('admin.api.integrations.health'),
            route('admin.api.drivers.index'),
            route('admin.api.dispatch.index'),
            route('admin.api.ml-predictions.index'),
            route('admin.api.analytics.index'),
            route('admin.api.analytics.export'),
        ];

        foreach ($adminApiEndpoints as $url) {
            $this->getJson($url)->assertUnauthorized();
        }

        foreach ($adminApiEndpoints as $url) {
            $this->actingAs($customer)->getJson($url)->assertForbidden();
        }
    }

    public function test_safe_routing_api_enforces_rate_limit(): void
    {
        $url = route('api.safe-routing.corridors');

        for ($i = 0; $i < 30; $i++) {
            $this->getJson($url)->assertOk();
        }

        $this->getJson($url)->assertTooManyRequests();
    }

    public function test_fleet_assignments_workbench_avoids_n_plus_one_queries(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $type = VehicleType::create([
            'name' => 'Standard Taxi',
            'description' => 'City',
            'passenger_capacity' => 4,
            'luggage_capacity' => 3,
            'base_fare' => 6.50,
            'per_km_rate' => 1.85,
            'per_minute_rate' => 0.35,
        ]);

        for ($i = 1; $i <= 8; $i++) {
            Vehicle::create([
                'vehicle_type_id' => $type->id,
                'name' => "Arctic Unit 0{$i}",
                'registration_number' => "OUL-90{$i}",
                'status' => 'active',
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($admin)
            ->get(route('admin.fleet.assignments'))
            ->assertOk();

        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        // With 8 vehicles, query count should remain bounded (no per-vehicle trips_today query)
        $this->assertLessThan(15, $queryCount, "Expected bounded query count on fleet assignments workbench, executed {$queryCount}.");
    }
}
