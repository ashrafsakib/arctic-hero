<?php

namespace App\Providers;

use App\Services\Integrations\ExternalApiClient;
use App\Services\Integrations\IntegrationHealthService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class Phase2ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ExternalApiClient::class);
        $this->app->singleton(IntegrationHealthService::class);
    }

    public function boot(): void
    {
        RateLimiter::for('phase2-routing', function (Request $request): Limit {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('phase2-api', function (Request $request): Limit {
            return Limit::perMinute(90)->by((string) ($request->user()?->id ?: $request->ip()));
        });
    }
}
