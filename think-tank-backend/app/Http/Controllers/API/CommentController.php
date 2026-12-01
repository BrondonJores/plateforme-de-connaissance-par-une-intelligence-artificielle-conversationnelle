<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Comment\StoreCommentRequest;
use App\Http\Requests\Comment\UpdateCommentRequest;
use App\Http\Resources\CommentResource;
use App\Models\Comment;
use App\Contracts\Comments\CommentManagementServiceContract as CommentManagementService;
use App\Contracts\Comments\CommentQueryServiceContract as CommentQueryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

class CommentController extends Controller
{
    use AuthorizesRequests;

    public function index(int $publicationId, CommentQueryService $comments): JsonResponse
    {
        return response()->json([
            'comments' => CommentResource::collection($comments->forPublication($publicationId)),
        ]);
    }

    public function store(StoreCommentRequest $request, CommentManagementService $management): JsonResponse
    {
        $comment = $management->create($request->validated(), (int) $request->user()->id);

        return response()->json([
            'message' => 'Commentaire ajouté',
            'comment' => new CommentResource($comment),
        ], 201);
    }

    public function update(UpdateCommentRequest $request, Comment $comment, CommentManagementService $management): JsonResponse
    {
        $comment = $management->update($comment, $request->validated());

        return response()->json([
            'message' => 'Commentaire mis à jour',
            'comment' => new CommentResource($comment),
        ]);
    }

    public function destroy(Comment $comment, CommentManagementService $management): JsonResponse
    {
        $this->authorize('delete', $comment);
        $management->delete($comment);

        return response()->json([
            'message' => 'Commentaire supprimé',
        ]);
    }
}