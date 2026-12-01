<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Forum\StoreTopicRequest;
use App\Http\Requests\Forum\UpdateTopicRequest;
use App\Http\Resources\ForumTopicCollection;
use App\Http\Resources\ForumTopicResource;
use App\Models\ForumTopic;
use App\Contracts\Forums\ForumTopicManagementServiceContract as ForumTopicManagementService;
use App\Contracts\Forums\ForumTopicQueryServiceContract as ForumTopicQueryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ForumTopicController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, ForumTopicQueryService $topics): JsonResponse
    {
        $items = $topics->paginate(
            $request->only(['category', 'search']),
            $request->integer('per_page', 15),
        );

        return response()->json(new ForumTopicCollection($items));
    }

    public function store(StoreTopicRequest $request, ForumTopicManagementService $management): JsonResponse
    {
        $topic = $management->create($request->validated(), (int) $request->user()->id);

        return response()->json([
            'message' => 'Topic créé',
            'topic' => new ForumTopicResource($topic),
        ], 201);
    }

    public function show(ForumTopic $topic, ForumTopicManagementService $management): JsonResponse
    {
        return response()->json([
            'topic' => new ForumTopicResource($management->recordView($topic)),
        ]);
    }

    public function update(UpdateTopicRequest $request, ForumTopic $topic, ForumTopicManagementService $management): JsonResponse
    {
        $topic = $management->update($topic, $request->validated());

        return response()->json([
            'message' => 'Topic mis à jour',
            'topic' => new ForumTopicResource($topic),
        ]);
    }

    public function destroy(ForumTopic $topic, ForumTopicManagementService $management): JsonResponse
    {
        $this->authorize('delete', $topic);
        $management->delete($topic);

        return response()->json([
            'message' => 'Topic supprimé',
        ]);
    }

    public function togglePin(Request $request, ForumTopic $topic, ForumTopicManagementService $management): JsonResponse
    {
        $this->authorize('pin', $topic);

        $topic = $management->togglePin($topic);

        return response()->json([
            'message' => $topic->is_pinned ? 'Topic épinglé' : 'Topic désépinglé',
            'topic' => new ForumTopicResource($topic),
        ]);
    }
}