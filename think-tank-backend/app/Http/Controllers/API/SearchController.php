<?php

namespace App\Http\Controllers\API;

use App\Contracts\Search\SiteSearchServiceContract as SiteSearchService;
use App\Http\Controllers\Controller;
use App\Http\Resources\EventCollection;
use App\Http\Resources\PublicationCollection;
use App\Http\Resources\UserCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, SiteSearchService $search): JsonResponse
    {
        $result = $search->search($request->query('q'), [
            'publications' => $request->integer('publications_per_page', 6),
            'experts' => $request->integer('experts_per_page', 6),
            'events' => $request->integer('events_per_page', 6),
        ]);

        return response()->json([
            'query' => $result['query'],
            'publications' => new PublicationCollection($result['publications']),
            'experts' => new UserCollection($result['experts']),
            'events' => new EventCollection($result['events']),
            'total' => $result['total'],
        ]);
    }
}