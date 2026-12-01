<?php

namespace App\Contracts\Categories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

interface CategoryQueryServiceContract
{
    public function roots(): Collection;

    public function findForDisplay(Category $category): Category;
}