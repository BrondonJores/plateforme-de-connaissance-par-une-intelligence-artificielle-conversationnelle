<?php

namespace App\Http\Controllers\API;

use App\Exceptions\Categories\CategoryHasPublicationsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Category\StoreCategoryRequest;
use App\Http\Requests\Category\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Contracts\Categories\CategoryManagementServiceContract as CategoryManagementService;
use App\Contracts\Categories\CategoryQueryServiceContract as CategoryQueryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of categories
     */
    public function index(CategoryQueryService $categories): JsonResponse
    {
        return response()->json([
            'categories' => CategoryResource::collection($categories->roots()),
        ]);
    }

    /**
     * Store a new category
     */
    public function store(StoreCategoryRequest $request, CategoryManagementService $management): JsonResponse
    {
        $category = $management->create($request->validated());

        return response()->json([
            'message' => 'Catégorie créée',
            'category' => new CategoryResource($category),
        ], 201);
    }

    /**
     * Display the specified category
     */
    public function show(Category $category, CategoryQueryService $categories): JsonResponse
    {
        return response()->json([
            'category' => new CategoryResource($categories->findForDisplay($category)),
        ]);
    }

    /**
     * Update the specified category
     */
    public function update(UpdateCategoryRequest $request, Category $category, CategoryManagementService $management): JsonResponse
    {
        $category = $management->update($category, $request->validated());

        return response()->json([
            'message' => 'Catégorie mise à jour',
            'category' => new CategoryResource($category),
        ]);
    }

    /**
     * Remove the specified category
     */
    public function destroy(Category $category, CategoryManagementService $management): JsonResponse
    {
        $this->authorize('delete', $category);

        try {
            $management->delete($category);
        } catch (CategoryHasPublicationsException) {
            return response()->json([
                'message' => 'Impossible de supprimer cette catégorie car elle contient des publications',
            ], 422);
        }

        return response()->json([
            'message' => 'Catégorie supprimée',
        ]);
    }
}