<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PromoCode;
use App\Models\User;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PromoAndReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_promo_code_validation_api_enforces_rules_and_calculates_discounts(): void
    {
        PromoCode::create([
            'code' => 'OULU15',
            'title' => 'Winter 15% Off',
            'discount_type' => PromoCode::TYPE_PERCENTAGE,
            'discount_value' => 15,
            'min_fare' => 20,
            'max_discount' => 10,
            'usage_limit' => 5,
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'EXPIRED5',
            'title' => 'Old Offer',
            'discount_type' => PromoCode::TYPE_FIXED,
            'discount_value' => 5,
            'expires_at' => now()->subDay(),
            'is_active' => true,
        ]);

        // Valid percentage discount capped at max_discount (€10)
        $this->postJson(route('api.promo-codes.validate'), ['code' => 'oulu15', 'subtotal' => 100])
            ->assertOk()
            ->assertJsonPath('valid', true)
            ->assertJsonPath('discount_amount', 10)
            ->assertJsonPath('final_total', 90);

        // Below min_fare fails
        $this->postJson(route('api.promo-codes.validate'), ['code' => 'OULU15', 'subtotal' => 15])
            ->assertUnprocessable()
            ->assertJsonPath('valid', false);

        // Expired code fails
        $this->postJson(route('api.promo-codes.validate'), ['code' => 'EXPIRED5', 'subtotal' => 50])
            ->assertUnprocessable()
            ->assertJsonPath('valid', false);
    }

    public function test_booking_checkout_applies_promo_code_increments_usage_and_renders_vat_receipt(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $vehicleType = VehicleType::create([
            'name' => 'Standard Taxi',
            'description' => 'City',
            'passenger_capacity' => 4,
            'luggage_capacity' => 3,
            'base_fare' => 10.00,
            'per_km_rate' => 2.00,
            'per_minute_rate' => 0.50,
            'status' => 'active',
        ]);

        $promo = PromoCode::create([
            'code' => 'AIRPORT10',
            'title' => 'Airport €10 Off',
            'discount_type' => PromoCode::TYPE_FIXED,
            'discount_value' => 10.00,
            'min_fare' => 10.00,
            'usage_limit' => 50,
            'is_active' => true,
        ]);

        // Submit booking with promo code
        $this->actingAs($customer)
            ->post(route('booking.store'), [
                'pickup_address' => 'Oulu Market Square',
                'pickup_lat' => 65.0136,
                'pickup_lng' => 25.4648,
                'destination_address' => 'Oulu Airport',
                'destination_lat' => 64.9296,
                'destination_lng' => 25.3546,
                'booking_date' => today()->addDay()->toDateString(),
                'booking_time' => '10:00',
                'passengers' => 2,
                'luggage_count' => 2,
                'vehicle_type_id' => $vehicleType->id,
                'promo_code' => 'AIRPORT10',
            ])
            ->assertRedirect(route('booking.complete'));

        $this->actingAs($customer)
            ->get(route('booking.complete'))
            ->assertRedirect();

        $booking = Booking::query()->firstOrFail();
        $this->assertSame('AIRPORT10', $booking->promo_code);
        $this->assertSame(10.0, (float) $booking->discount_amount);
        $this->assertSame(1, $promo->fresh()->used_count);
        $this->assertNotEmpty($booking->invoice_number);

        // Admin updates payment status to paid
        $this->actingAs($admin)
            ->patch(route('admin.bookings.update', $booking), [
                'status' => Booking::CONFIRMED,
                'payment_status' => 'paid',
            ])
            ->assertRedirect(route('admin.bookings.show', $booking));

        $this->assertSame('paid', $booking->fresh()->payment_status);
        $this->assertNotNull($booking->fresh()->paid_at);

        // Customer & admin can view receipt; other customer receives 403
        $this->actingAs($customer)
            ->get(route('bookings.receipt', $booking))
            ->assertOk()
            ->assertSeeText($booking->invoice_number)
            ->assertSeeText('AIRPORT10')
            ->assertSeeText('Finnish passenger transport VAT (10%)');

        $this->actingAs($otherCustomer)
            ->get(route('bookings.receipt', $booking))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.bookings.receipt', $booking))
            ->assertOk()
            ->assertSeeText($booking->invoice_number);
    }

    public function test_admin_can_manage_promo_codes_crud(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        $this->actingAs($customer)->get(route('admin.promo-codes.index'))->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.promo-codes.store'), [
                'code' => 'hotel20',
                'title' => 'Partner Hotel 20% Off',
                'discount_type' => PromoCode::TYPE_PERCENTAGE,
                'discount_value' => 20,
                'min_fare' => 25,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.promo-codes.index'));

        $promo = PromoCode::where('code', 'HOTEL20')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.promo-codes.index'))
            ->assertOk()
            ->assertSeeText('HOTEL20');

        $this->actingAs($admin)
            ->patch(route('admin.promo-codes.update', $promo), [
                'code' => 'HOTEL20',
                'title' => 'Partner Hotel Updated',
                'discount_type' => PromoCode::TYPE_PERCENTAGE,
                'discount_value' => 15,
                'min_fare' => 20,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.promo-codes.index'));

        $this->assertSame('Partner Hotel Updated', $promo->fresh()->title);

        $this->actingAs($admin)
            ->delete(route('admin.promo-codes.destroy', $promo))
            ->assertRedirect(route('admin.promo-codes.index'));

        $this->assertDatabaseMissing('promo_codes', ['id' => $promo->id]);
    }
}
