<?php

namespace App\Contracts;

interface RiskPredictionServiceInterface
{
    /**
     * Score candidate routes using the external ML prediction API or deterministic winter fallback.
     *
     * @param  array<int, array<string, mixed>>  $routes
     * @param  array<string, mixed>  $context
     * @return array{
     *     source: string,
     *     model_version: string,
     *     latency_ms: int,
     *     routes: array<int, array<string, mixed>>,
     *     weather_context: array<string, mixed>,
     *     disclaimer: string
     * }
     */
    public function scoreRoutes(array $routes, array $context = []): array;

    /**
     * Report current ML service configuration and connectivity status.
     *
     * @return array<string, mixed>
     */
    public function health(): array;
}
