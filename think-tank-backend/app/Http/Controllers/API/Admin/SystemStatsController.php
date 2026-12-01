<?php

namespace App\Http\Controllers\API\Admin;

use App\Contracts\Admin\SystemStatsServiceContract as SystemStatsService;
use App\Http\Controllers\Controller;
use App\Http\Resources\SystemStatsResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemStatsController extends Controller
{
    public function __invoke(Request $request, SystemStatsService $stats): JsonResponse
    {
        return response()->json(
            (new SystemStatsResource($stats->current()))->toArray($request),
        );
    }
}