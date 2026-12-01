<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TagPolicy
{
    public function viewAny(?User $user): bool
    {
        return true; // Tout le monde peut voir les tags
    }

    public function create(User $user): bool
    {
        return $user->can('manage tags');
    }

    public function update(User $user, Tag $tag): bool
    {
        return $user->can('manage tags');
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $user->can('manage tags');
    }
}
