<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Integrations\ExternalApiClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase2BackendArchitectureTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase2_configuration_and_admin_health_endpoint_work(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->getJson(route('admin.api.integrations.health'))->assertUnauthorized();
        $this->actingAs($customer)->getJson(route('admin.api.integrations.health'))->assertForbidden();

        $this->actingAs($admin)
            ->getJson(route('admin.api.integrations.health'))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('data.overall', 'operational')
            ->assertJsonPath('data.database.status', 'ok')
            ->assertJsonStructure([
                'status',
                'data' => [
                    'overall',
                    'database',
                    'storage',
                    'routing_engine' => ['driver', 'endpoint_configured', 'mode'],
                    'ml_risk_service' => ['driver', 'endpoint_configured', 'model_version', 'mode'],
                    'dispatch' => ['conflict_buffer_minutes', 'document_expiry_warning_days'],
                ],
                'meta' => ['timestamp'],
            ]);
    }

    public function test_external_api_client_handles_success_and_graceful_fallback_on_failure(): void
    {
        Http::fake([
            'https://ml.arctichero.test/predict' => Http::response(['risk_score' => 21], 200),
            'https://ml.arctichero.test/fail' => Http::response(['error' => 'upstream down'], 503),
        ]);

        $client = app(ExternalApiClient::class);

        $ok = $client->postJson('https://ml.arctichero.test/predict', ['origin' => [65.01, 25.46]], 3, 0, 'secret-token');
        $this->assertTrue($ok['ok']);
        $this->assertSame(200, $ok['status']);
        $this->assertSame(21, $ok['data']['risk_score']);

        $failed = $client->postJson('https://ml.arctichero.test/fail', ['origin' => [65.01, 25.46]], 3, 0);
        $this->assertFalse($failed['ok']);
        $this->assertSame(503, $failed['status']);
        $this->assertNull($failed['data']);
    }
}
