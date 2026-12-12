<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\DriverDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverManagementBackendTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_driver_in_database(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($admin)
            ->post(route('admin.drivers.store'), [
                'name' => 'Kari Nieminen',
                'code' => 'drv-301',
                'email' => 'KARI@arctichero.fi',
                'phone' => '+358 40 500 9988',
                'license_number' => 'fi-oul-77123',
                'license_expires_at' => today()->addYears(2)->toDateString(),
                'status' => Driver::STATUS_AVAILABLE,
                'shift_zone' => 'Oulu Airport',
            ])
            ->assertRedirect();

        $driver = Driver::query()->firstOrFail();
        $this->assertSame('DRV-301', $driver->code);
        $this->assertSame('kari@arctichero.fi', $driver->email);
        $this->assertSame('FI-OUL-77123', $driver->license_number);

        $this->actingAs($admin)
            ->patch(route('admin.drivers.update', $driver), [
                'name' => 'Kari Nieminen Updated',
                'code' => 'DRV-301',
                'email' => 'kari@arctichero.fi',
                'phone' => '+358 40 500 9988',
                'license_number' => 'FI-OUL-77123',
                'license_expires_at' => today()->addYears(3)->toDateString(),
                'status' => Driver::STATUS_ON_DUTY,
            ])
            ->assertRedirect(route('admin.drivers.show', $driver));

        $this->assertDatabaseHas('drivers', [
            'id' => $driver->id,
            'name' => 'Kari Nieminen Updated',
            'status' => Driver::STATUS_ON_DUTY,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.drivers.destroy', $driver))
            ->assertRedirect(route('admin.drivers.index'));

        $this->assertDatabaseMissing('drivers', ['id' => $driver->id]);
    }

    public function test_driver_api_handles_document_upload_verification_compliance_blocking_and_cleanup(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $driver = Driver::create([
            'code' => 'DRV-401',
            'name' => 'Laura Salonen',
            'email' => 'laura@arctichero.fi',
            'phone' => '+358 40 310 4422',
            'license_number' => 'FI-OUL-44112',
            'license_expires_at' => today()->addYears(2),
            'status' => Driver::STATUS_OFF_DUTY,
        ]);

        $otherDriver = Driver::create([
            'code' => 'DRV-402',
            'name' => 'Tomi Heikkinen',
            'email' => 'tomi@arctichero.fi',
            'phone' => '+358 40 310 4423',
            'license_number' => 'FI-OUL-44113',
            'license_expires_at' => today()->addYears(2),
            'status' => Driver::STATUS_OFF_DUTY,
        ]);

        // Upload expired document via API
        $expiredUpload = $this->actingAs($admin)
            ->post(route('admin.api.drivers.documents.store', $driver), [
                'type' => 'Taxi Driver Permit',
                'number' => 'tdp-5501',
                'issued_at' => today()->subYears(3)->toDateString(),
                'expires_at' => today()->subDays(5)->toDateString(),
                'status' => DriverDocument::STATUS_PENDING,
                'file' => UploadedFile::fake()->create('permit.pdf', 120, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.number', 'TDP-5501')
            ->assertJsonPath('data.status', DriverDocument::STATUS_EXPIRED);

        $docId = $expiredUpload->json('data.id');
        $doc = DriverDocument::findOrFail($docId);
        Storage::disk('public')->assertExists($doc->file_path);

        // Compliance guard blocks placing driver on duty while expired permit exists
        $this->actingAs($admin)
            ->patchJson(route('admin.api.drivers.status', $driver), ['status' => Driver::STATUS_ON_DUTY])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        // Cross-driver document isolation returns 404
        $this->actingAs($admin)
            ->patchJson(route('admin.api.drivers.documents.update', [$otherDriver, $doc]), ['status' => DriverDocument::STATUS_VERIFIED])
            ->assertNotFound();

        // Deleting expired document removes file and restores eligibility
        $storedPath = $doc->file_path;
        $this->actingAs($admin)
            ->deleteJson(route('admin.api.drivers.documents.destroy', [$driver, $doc]))
            ->assertOk()
            ->assertJsonPath('data.deleted', true);

        Storage::disk('public')->assertMissing($storedPath);

        // Now driver can go on duty cleanly
        $this->actingAs($admin)
            ->patchJson(route('admin.api.drivers.status', $driver), ['status' => Driver::STATUS_ON_DUTY])
            ->assertOk()
            ->assertJsonPath('data.status', Driver::STATUS_ON_DUTY);
    }
}
