<?php

namespace App\Policies;

use App\Models\ForumTopic;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ForumTopicPolicy
{
    public function viewAny(?User $user): bool
    {
        return true; // Tout le monde peut voir le forum
    }

    public function view(?User $user, ForumTopic $topic): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('create topics');
    }

    public function update(User $user, ForumTopic $topic): bool
    {
        // Moderator peut modifier tous les topics
        if ($user->can('moderate forum')) {
            return true;
        }

        // L'auteur peut modifier son topic
        return $user->can('edit own topics')
            && $user->id === $topic->created_by;
    }

    public function delete(User $user, ForumTopic $topic): bool
    {
        // Moderator peut supprimer tous les topics
        if ($user->can('delete all topics')) {
            return true;
        }

        // L'auteur peut supprimer son topic
        return $user->can('delete own topics')
            && $user->id === $topic->created_by;
    }

    public function reply(User $user): bool
    {
        return $user->can('reply topics');
    }

    public function pin(User $user, ForumTopic $topic): bool
    {
        return $user->can('pin topics');
    }

    public function moderate(User $user): bool
    {
        return $user->can('moderate forum');
    }
}