<?php

namespace App\Services\Categories;

use App\Contracts\Categories\CategoryQueryServiceContract;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryQueryService implements CategoryQueryServiceContract
{
    public function roots(): Collection
    {
        return Category::query()
            ->withCount('publications')
            ->with('children')
            ->whereNull('parent_id')
            ->get();
    }

    public function findForDisplay(Category $category): Category
    {
        return $category->load([
            'children',
            'publications' => function ($query) {
                $query->published()->latest()->limit(10);
            },
        ]);
    }
}