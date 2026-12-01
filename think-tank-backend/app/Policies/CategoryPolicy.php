<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CategoryPolicy
{
    public function viewAny(?User $user): bool
    {
        return true; // Tout le monde peut voir les catégories
    }

    public function create(User $user): bool
    {
        return $user->can('manage categories');
    }

    public function update(User $user, Category $category): bool
    {
        return $user->can('manage categories');
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->can('manage categories');
    }
}
