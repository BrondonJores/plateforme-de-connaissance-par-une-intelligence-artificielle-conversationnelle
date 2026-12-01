<?php

namespace App\Contracts\Categories;

use App\Models\Category;

interface CategoryManagementServiceContract
{
    public function create(array $attributes): Category;

    public function update(Category $category, array $attributes): Category;

    public function delete(Category $category): void;
}