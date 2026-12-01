<?php

namespace App\Services\Categories;

use App\Contracts\Categories\CategoryManagementServiceContract;
use App\Exceptions\Categories\CategoryHasPublicationsException;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryManagementService implements CategoryManagementServiceContract
{
    public function create(array $attributes): Category
    {
        $attributes['slug'] = Str::slug($attributes['name']);

        return Category::create($attributes);
    }

    public function update(Category $category, array $attributes): Category
    {
        if (isset($attributes['name'])) {
            $attributes['slug'] = Str::slug($attributes['name']);
        }

        $category->update($attributes);

        return $category->fresh();
    }

    public function delete(Category $category): void
    {
        if ($category->publications()->exists()) {
            throw new CategoryHasPublicationsException('Category still has publications.');
        }

        DB::transaction(function () use ($category) {
            $category->delete();
        });
    }
}