<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Models\VehicleType;
use App\Notifications\CustomerRideAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationAndReminderBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatch_sends_driver_alert_and_customer_can_manage_notifications_and_preferences(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $otherCustomer = User::factory()->create(['role' => 'customer', 'status' => 'active']);

        // Opt customer into in-app only so database notification is persisted without external mail dependency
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

        $driver = Driver::create([
            'code' => 'DRV-801',
            'name' => 'Mikko Alert',
            'email' => 'mikko.alert@arctichero.fi',
            'phone' => '+358 40 801 0001',
            'license_number' => 'FI-801',
            'license_expires_at' => today()->addYear(),
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        $booking = Booking::create([
            'booking_code' => 'AH-NTF-001',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $type->id,
            'pickup_address' => 'Oulu Market Square',
            'destination_address' => 'Oulu Airport',
            'booking_date' => today()->toDateString(),
            'booking_time' => '18:00:00',
            'passengers' => 2,
            'luggage_count' => 2,
            'base_fare' => 6.50,
            'distance_fare' => 28.00,
            'time_fare' => 5.00,
            'total_fare' => 39.50,
            'status' => Booking::PENDING,
        ]);

        // Dispatch triggers persisted customer notification automatically
        $this->actingAs($admin)
            ->patchJson(route('admin.api.dispatch.update', $booking), [
                'driver_id' => $driver->id,
                'dispatch_status' => 'dispatched',
            ])
            ->assertOk();

        $notification = $customer->fresh()->notifications()->firstOrFail();
        $this->assertSame('dispatch', $notification->data['category']);
        $this->assertSame('AH-NTF-001', $notification->data['booking_code']);

        // Other customer cannot access or modify this notification
        $this->actingAs($otherCustomer)
            ->patchJson(route('api.notifications.read', $notification->id), ['read' => true])
            ->assertNotFound();

        // Owner marks read, updates preferences, and dismisses
        $this->actingAs($customer)
            ->patchJson(route('api.notifications.read', $notification->id), ['read' => true])
            ->assertOk()
            ->assertJsonPath('data.read', true);

        $this->actingAs($customer)
            ->patchJson(route('api.notifications.preferences'), [
                'reminder_24h' => false,
                'preferred_channel' => 'in_app_only',
            ])
            ->assertOk()
            ->assertJsonPath('data.reminder_24h', false)
            ->assertJsonPath('data.preferred_channel', 'in_app_only');

        $this->actingAs($customer)
            ->deleteJson(route('api.notifications.destroy', $notification->id))
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        $this->assertSame(0, $customer->fresh()->notifications()->count());
    }

    public function test_booking_reminder_command_sends_upcoming_reminders_idempotently(): void
    {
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

        $upcoming = now()->addHours(4);
        Booking::create([
            'booking_code' => 'AH-REM-001',
            'customer_id' => $customer->id,
            'vehicle_type_id' => $type->id,
            'pickup_address' => 'Oulu Railway Station',
            'destination_address' => 'Oulu Airport',
            'booking_date' => $upcoming->toDateString(),
            'booking_time' => $upcoming->format('H:i:00'),
            'passengers' => 1,
            'luggage_count' => 1,
            'base_fare' => 6.50,
            'distance_fare' => 28.00,
            'time_fare' => 5.00,
            'total_fare' => 39.50,
            'status' => Booking::CONFIRMED,
        ]);

        // First run sends 1 reminder
        $this->artisan('bookings:send-reminders', ['--hours' => 24])
            ->expectsOutputToContain('Dispatched 1 upcoming booking reminder(s)')
            ->assertSuccessful();

        $this->assertSame(1, $customer->fresh()->notifications()->where('type', CustomerRideAlert::class)->count());

        // Second run is idempotent — sends 0 duplicates
        $this->artisan('bookings:send-reminders', ['--hours' => 24])
            ->expectsOutputToContain('Dispatched 0 upcoming booking reminder(s)')
            ->assertSuccessful();
    }
}
