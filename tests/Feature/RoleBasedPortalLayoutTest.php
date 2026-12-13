<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleBasedPortalLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_stays_inside_driver_portal_header_and_footer_across_driver_and_shared_pages(): void
    {
        $driverUser = User::factory()->create([
            'name' => 'Mikko Virtanen',
            'email' => 'mikko.layout@arctichero.fi',
            'role' => 'driver',
            'status' => 'active',
        ]);

        Driver::create([
            'user_id' => $driverUser->id,
            'code' => 'DRV-901',
            'name' => 'Mikko Virtanen',
            'email' => $driverUser->email,
            'phone' => '+358 40 512 8801',
            'license_number' => 'FI-OUL-99001',
            'license_expires_at' => now()->addYear()->toDateString(),
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        foreach ([route('driver.dashboard'), route('safe-routing.index'), route('routes.index')] as $url) {
            $this->actingAs($driverUser)
                ->get($url)
                ->assertOk()
                ->assertSee('data-portal-shell="driver"', false)
                ->assertSee('data-portal-header="driver"', false)
                ->assertSee('data-portal-footer="driver"', false)
                ->assertSeeText('DRIVER PORTAL')
                ->assertDontSee('data-portal-header="public"', false)
                ->assertDontSee('data-portal-footer="public"', false)
                ->assertDontSee('data-portal-header="customer"', false);
        }

        // Driver view on safe-routing shows driver return link instead of customer booking CTA
        $this->actingAs($driverUser)
            ->get(route('safe-routing.index'))
            ->assertOk()
            ->assertSeeText('Back to my trips')
            ->assertDontSeeText('Book this route');
    }

    public function test_admin_stays_inside_admin_sidebar_and_footer_on_safe_routing_and_routes(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        foreach ([route('admin.dashboard'), route('safe-routing.index'), route('routes.index')] as $url) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertSee('data-portal-shell="admin"', false)
                ->assertSee('data-portal-footer="admin"', false)
                ->assertSeeText('ADMIN PORTAL')
                ->assertDontSee('data-portal-header="public"', false)
                ->assertDontSee('data-portal-footer="public"', false);
        }
    }

    public function test_customer_stays_inside_customer_portal_header_and_footer_on_shared_pages(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'status' => 'active',
        ]);

        foreach ([route('dashboard'), route('safe-routing.index'), route('journey-planner.index'), route('routes.index')] as $url) {
            $this->actingAs($customer)
                ->get($url)
                ->assertOk()
                ->assertSee('data-portal-shell="customer"', false)
                ->assertSee('data-portal-header="customer"', false)
                ->assertSee('data-portal-footer="customer"', false)
                ->assertDontSee('data-portal-header="public"', false)
                ->assertDontSee('data-portal-footer="public"', false);
        }
    }

    public function test_guest_sees_public_header_and_footer_on_safe_routing_journey_planner_and_routes(): void
    {
        foreach ([route('safe-routing.index'), route('journey-planner.index'), route('routes.index')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('data-portal-shell="public"', false)
                ->assertSee('data-portal-header="public"', false)
                ->assertSee('data-portal-footer="public"', false)
                ->assertDontSee('data-portal-header="driver"', false)
                ->assertDontSee('data-portal-header="customer"', false);
        }
    }
}
