<?php

namespace App\Http\Controllers\API;

use App\Contracts\Publications\PublicationManagementServiceContract as PublicationManagementService;
use App\Contracts\Publications\PublicationQueryServiceContract as PublicationQueryService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Publication\StorePublicationRequest;
use App\Http\Requests\Publication\UpdatePublicationRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\PublicationCollection;
use App\Http\Resources\PublicationResource;
use App\Http\Resources\TagResource;
use App\Models\Publication;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicationController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, PublicationQueryService $publications): JsonResponse
    {
        $items = $publications->paginatePublished(
            $request->only(['category', 'tag', 'search', 'format', 'sort_by', 'sort_order']),
            $request->integer('per_page', 12),
        );

        return response()->json(new PublicationCollection($items));
    }

    public function store(StorePublicationRequest $request, PublicationManagementService $management): JsonResponse
    {
        $publication = $management->create(
            $request->validated(),
            (int) $request->user()->id,
            $request->file('cover_image'),
            $request->file('file_attachment'),
        );

        return response()->json([
            'message' => 'Publication créée avec succès',
            'publication' => new PublicationResource($publication),
        ], 201);
    }

    public function show(string $slug, PublicationQueryService $publications): JsonResponse
    {
        return response()->json([
            'publication' => new PublicationResource($publications->findBySlugForDisplay($slug)),
        ]);
    }

    public function update(
        UpdatePublicationRequest $request,
        Publication $publication,
        PublicationManagementService $management,
    ): JsonResponse {
        $publication = $management->update(
            $publication,
            $request->validated(),
            $request->file('cover_image'),
            $request->file('file_attachment'),
            $request->has('co_authors'),
            $request->has('tags'),
        );

        return response()->json([
            'message' => 'Publication mise à jour',
            'publication' => new PublicationResource($publication),
        ]);
    }

    public function destroy(Publication $publication, PublicationManagementService $management): JsonResponse
    {
        $this->authorize('delete', $publication);

        $management->delete($publication);

        return response()->json([
            'message' => 'Publication supprimée',
        ]);
    }

    public function byCategory(string $slug, PublicationQueryService $publications): JsonResponse
    {
        $result = $publications->paginateByCategory($slug);

        return response()->json([
            'category' => new CategoryResource($result['category']),
            'publications' => new PublicationCollection($result['publications']),
        ]);
    }

    public function byTag(string $name, PublicationQueryService $publications): JsonResponse
    {
        $result = $publications->paginateByTag($name);

        return response()->json([
            'tag' => new TagResource($result['tag']),
            'publications' => new PublicationCollection($result['publications']),
        ]);
    }

    public function search(Request $request, PublicationQueryService $publications): JsonResponse
    {
        $items = $publications->searchPublished($request->get('q'));

        return response()->json(new PublicationCollection($items));
    }

    public function categories(PublicationQueryService $publications): JsonResponse
    {
        return response()->json([
            'categories' => CategoryResource::collection($publications->categories()),
        ]);
    }

    public function tags(PublicationQueryService $publications): JsonResponse
    {
        return response()->json([
            'tags' => TagResource::collection($publications->tags()),
        ]);
    }
}