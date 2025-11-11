<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Analytics\AnalyticsRequest;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsService $analyticsService)
    {
    }

    public function posts(AnalyticsRequest $request): JsonResponse
    {
        return api_response(
            $this->analyticsService->posts($request->filters())
        );
    }

    public function comments(AnalyticsRequest $request): JsonResponse
    {
        return api_response(
            $this->analyticsService->comments($request->filters())
        );
    }

    public function users(AnalyticsRequest $request): JsonResponse
    {
        return api_response(
            $this->analyticsService->users()
        );
    }
}


