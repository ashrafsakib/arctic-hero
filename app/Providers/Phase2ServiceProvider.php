<?php

namespace App\Providers;

use App\Contracts\RiskPredictionServiceInterface;
use App\Contracts\RoutingEngineInterface;
use App\Services\Integrations\ExternalApiClient;
use App\Services\Integrations\IntegrationHealthService;
use App\Services\Risk\MlRiskPredictionService;
use App\Services\Routing\OsrmRoutingEngine;
use App\Services\Routing\RouteRecommendationService;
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
        $this->app->singleton(RoutingEngineInterface::class, OsrmRoutingEngine::class);
        $this->app->singleton(RiskPredictionServiceInterface::class, MlRiskPredictionService::class);
        $this->app->singleton(RouteRecommendationService::class);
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
