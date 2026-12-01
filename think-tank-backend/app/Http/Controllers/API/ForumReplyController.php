<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Forum\StoreReplyRequest;
use App\Http\Requests\Forum\UpdateReplyRequest;
use App\Http\Resources\ForumReplyResource;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Contracts\Forums\ForumReplyManagementServiceContract as ForumReplyManagementService;
use App\Contracts\Forums\ForumReplyQueryServiceContract as ForumReplyQueryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

class ForumReplyController extends Controller
{
    use AuthorizesRequests;

    public function index(ForumTopic $topic, ForumReplyQueryService $replies): JsonResponse
    {
        return response()->json([
            'replies' => ForumReplyResource::collection($replies->forTopic($topic)),
        ]);
    }

    public function store(StoreReplyRequest $request, ForumReplyManagementService $management): JsonResponse
    {
        $reply = $management->create($request->validated(), (int) $request->user()->id);

        return response()->json([
            'message' => 'Réponse ajoutée',
            'reply' => new ForumReplyResource($reply),
        ], 201);
    }

    public function update(UpdateReplyRequest $request, ForumReply $reply, ForumReplyManagementService $management): JsonResponse
    {
        $reply = $management->update($reply, $request->validated());

        return response()->json([
            'message' => 'Réponse mise à jour',
            'reply' => new ForumReplyResource($reply),
        ]);
    }

    public function destroy(ForumReply $reply, ForumReplyManagementService $management): JsonResponse
    {
        $this->authorize('delete', $reply);
        $management->delete($reply);

        return response()->json([
            'message' => 'Réponse supprimée',
        ]);
    }
}