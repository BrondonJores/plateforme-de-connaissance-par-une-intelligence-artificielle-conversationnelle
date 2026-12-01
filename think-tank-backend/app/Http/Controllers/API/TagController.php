<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tag\StoreTagRequest;
use App\Http\Requests\Tag\UpdateTagRequest;
use App\Http\Resources\TagResource;
use App\Models\Tag;
use App\Contracts\Tags\TagManagementServiceContract as TagManagementService;
use App\Contracts\Tags\TagQueryServiceContract as TagQueryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of tags
     */
    public function index(Request $request, TagQueryService $tags): JsonResponse
    {
        return response()->json([
            'tags' => TagResource::collection($tags->all($request->only(['search', 'sort']))),
        ]);
    }

    /**
     * Store a new tag
     */
    public function store(StoreTagRequest $request, TagManagementService $management): JsonResponse
    {
        $tag = $management->create($request->validated());

        return response()->json([
            'message' => 'Tag créé',
            'tag' => new TagResource($tag),
        ], 201);
    }

    /**
     * Display the specified tag
     */
    public function show(Tag $tag, TagQueryService $tags): JsonResponse
    {
        return response()->json([
            'tag' => new TagResource($tags->findForDisplay($tag)),
        ]);
    }

    /**
     * Update the specified tag
     */
    public function update(UpdateTagRequest $request, Tag $tag, TagManagementService $management): JsonResponse
    {
        $tag = $management->update($tag, $request->validated());

        return response()->json([
            'message' => 'Tag mis à jour',
            'tag' => new TagResource($tag),
        ]);
    }

    /**
     * Remove the specified tag
     */
    public function destroy(Tag $tag, TagManagementService $management): JsonResponse
    {
        $this->authorize('delete', $tag);

        $management->delete($tag);

        return response()->json([
            'message' => 'Tag supprimé',
        ]);
    }

    /**
     * Get popular tags
     */
    public function popular(Request $request, TagQueryService $tags): JsonResponse
    {
        return response()->json([
            'tags' => TagResource::collection($tags->popular($request->integer('limit', 20))),
        ]);
    }
}