<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Contracts\Analytics\AdminAnalyticsServiceContract as AdminAnalyticsService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    use AuthorizesRequests;

    public function dashboard(AdminAnalyticsService $analytics): JsonResponse
    {
        $this->authorize('view analytics');

        return response()->json($analytics->dashboard());
    }

    public function publications(Request $request, AdminAnalyticsService $analytics): JsonResponse
    {
        $this->authorize('view analytics');

        return response()->json(
            $analytics->publications(max(1, min(365, $request->integer('period', 30)))),
        );
    }

    public function activity(Request $request, AdminAnalyticsService $analytics): JsonResponse
    {
        $this->authorize('view activity logs');

        return response()->json(
            $analytics->activity(max(1, min(90, $request->integer('period', 7)))),
        );
    }

    public function events(AdminAnalyticsService $analytics): JsonResponse
    {
        $this->authorize('view analytics');

        return response()->json($analytics->events());
    }
}