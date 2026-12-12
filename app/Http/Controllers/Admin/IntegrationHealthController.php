<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Integrations\IntegrationHealthService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class IntegrationHealthController extends Controller
{
    public function __invoke(IntegrationHealthService $health): JsonResponse
    {
        return ApiResponse::ok($health->summary());
    }
}
