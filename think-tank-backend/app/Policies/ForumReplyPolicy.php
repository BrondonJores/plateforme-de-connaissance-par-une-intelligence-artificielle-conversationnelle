<?php

namespace App\Policies;

use App\Models\ForumReply;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ForumReplyPolicy
{
    public function create(User $user): bool
    {
        return $user->can('reply topics');
    }

    public function update(User $user, ForumReply $reply): bool
    {
        // Moderator
        if ($user->can('moderate forum')) {
            return true;
        }

        // L'auteur
        return $user->id === $reply->user_id;
    }

    public function delete(User $user, ForumReply $reply): bool
    {
        // Moderator
        if ($user->can('moderate forum')) {
            return true;
        }

        // L'auteur
        return $user->id === $reply->user_id;
    }
}
