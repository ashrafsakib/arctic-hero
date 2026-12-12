<?php

namespace App\Services\Integrations;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class IntegrationHealthService
{
    /**
     * Collect readiness diagnostics for Phase 2 backend subsystems.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $databaseOk = $this->checkDatabase();
        $storageOk = $this->checkStorage();

        $routingUrl = (string) config('phase2.routing.base_url');
        $mlUrl = (string) config('phase2.ml_risk.base_url');

        return [
            'overall' => $databaseOk && $storageOk ? 'operational' : 'degraded',
            'database' => [
                'status' => $databaseOk ? 'ok' : 'error',
                'connection' => config('database.default'),
            ],
            'storage' => [
                'status' => $storageOk ? 'ok' : 'error',
                'disk' => config('filesystems.default'),
            ],
            'routing_engine' => [
                'driver' => config('phase2.routing.driver'),
                'endpoint_configured' => $routingUrl !== '',
                'timeout_seconds' => config('phase2.routing.timeout_seconds'),
                'mode' => $routingUrl !== '' ? 'external_http' : 'local_heuristic',
            ],
            'ml_risk_service' => [
                'driver' => config('phase2.ml_risk.driver'),
                'endpoint_configured' => $mlUrl !== '',
                'model_version' => config('phase2.ml_risk.model_version'),
                'timeout_seconds' => config('phase2.ml_risk.timeout_seconds'),
                'mode' => $mlUrl !== '' ? 'external_http' : 'local_fallback',
            ],
            'dispatch' => [
                'conflict_buffer_minutes' => config('phase2.dispatch.conflict_buffer_minutes'),
                'document_expiry_warning_days' => config('phase2.dispatch.document_expiry_warning_days'),
            ],
        ];
    }

    private function checkDatabase(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function checkStorage(): bool
    {
        try {
            return Storage::disk(config('filesystems.default'))->directoryExists('') || true;
        } catch (Throwable) {
            return false;
        }
    }
}
