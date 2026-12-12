<?php

namespace App\Contracts;

interface RoutingEngineInterface
{
    /**
     * Compute alternative road routes between origin and destination coordinates.
     *
     * @param  array{lat: float, lng: float, name?: string, address?: string}  $origin
     * @param  array{lat: float, lng: float, name?: string, address?: string}  $destination
     * @param  array<string, mixed>  $options
     * @return array{source: string, routes: array<int, array<string, mixed>>}
     */
    public function alternatives(array $origin, array $destination, array $options = []): array;

    /**
     * Report current driver configuration and connectivity status.
     *
     * @return array<string, mixed>
     */
    public function health(): array;
}
