<?php

namespace App\Services\Integrations;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Resilient HTTP client wrapper for external Phase 2 routing and ML risk services.
 * Measures request latency, applies timeouts/retries, and degrades gracefully on failure.
 */
class ExternalApiClient
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array{ok: bool, status: int|null, data: array<string, mixed>|null, latency_ms: int, error: string|null}
     */
    public function postJson(
        string $url,
        array $payload,
        int $timeoutSeconds = 5,
        int $retries = 1,
        ?string $bearerToken = null,
        array $headers = []
    ): array {
        return $this->send('POST', $url, $payload, $timeoutSeconds, $retries, $bearerToken, $headers);
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $headers
     * @return array{ok: bool, status: int|null, data: array<string, mixed>|null, latency_ms: int, error: string|null}
     */
    public function getJson(
        string $url,
        array $query = [],
        int $timeoutSeconds = 5,
        int $retries = 1,
        ?string $bearerToken = null,
        array $headers = []
    ): array {
        return $this->send('GET', $url, $query, $timeoutSeconds, $retries, $bearerToken, $headers);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     * @return array{ok: bool, status: int|null, data: array<string, mixed>|null, latency_ms: int, error: string|null}
     */
    private function send(
        string $method,
        string $url,
        array $data,
        int $timeoutSeconds,
        int $retries,
        ?string $bearerToken,
        array $headers
    ): array {
        $startedAt = microtime(true);

        try {
            $request = $this->buildRequest($timeoutSeconds, $retries, $bearerToken, $headers);
            $response = strtoupper($method) === 'POST'
                ? $request->post($url, $data)
                : $request->get($url, $data);

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($response->successful()) {
                $decoded = $response->json();

                return [
                    'ok' => true,
                    'status' => $response->status(),
                    'data' => is_array($decoded) ? $decoded : null,
                    'latency_ms' => $latencyMs,
                    'error' => null,
                ];
            }

            Log::warning('Phase 2 external API returned non-success status.', [
                'method' => $method,
                'url' => $url,
                'status' => $response->status(),
                'latency_ms' => $latencyMs,
            ]);

            return [
                'ok' => false,
                'status' => $response->status(),
                'data' => null,
                'latency_ms' => $latencyMs,
                'error' => "Upstream returned HTTP {$response->status()}",
            ];
        } catch (Throwable $exception) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

            Log::warning('Phase 2 external API request failed; falling back gracefully.', [
                'method' => $method,
                'url' => $url,
                'latency_ms' => $latencyMs,
                'error' => $exception->getMessage(),
            ]);

            return [
                'ok' => false,
                'status' => null,
                'data' => null,
                'latency_ms' => $latencyMs,
                'error' => $exception->getMessage(),
            ];
        }
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function buildRequest(int $timeoutSeconds, int $retries, ?string $bearerToken, array $headers): PendingRequest
    {
        $request = Http::acceptJson()
            ->timeout(max(1, $timeoutSeconds))
            ->connectTimeout(min(3, max(1, $timeoutSeconds)));

        if ($retries > 0) {
            $request = $request->retry($retries, 150, null, false);
        }

        if ($bearerToken) {
            $request = $request->withToken($bearerToken);
        }

        if ($headers !== []) {
            $request = $request->withHeaders($headers);
        }

        return $request;
    }
}
