<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CommentPolicy
{
    public function viewAny(?User $user): bool
    {
        return true; // Tout le monde peut voir les commentaires
    }

    public function create(User $user): bool
    {
        return $user->can('create comments');
    }

    public function update(User $user, Comment $comment): bool
    {
        // L'auteur peut modifier son commentaire
        return $user->can('edit own comments')
            && $user->id === $comment->user_id;
    }

    public function delete(User $user, Comment $comment): bool
    {
        // Moderator peut supprimer tous les commentaires
        if ($user->can('delete all comments')) {
            return true;
        }

        // L'auteur peut supprimer son commentaire
        return $user->can('delete own comments')
            && $user->id === $comment->user_id;
    }

    public function moderate(User $user): bool
    {
        return $user->can('moderate comments');
    }
}
