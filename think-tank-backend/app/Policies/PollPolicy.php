<?php

namespace App\Policies;

use App\Models\Poll;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PollPolicy
{
    public function viewAny(?User $user): bool
    {
        return true; // Tout le monde peut voir les sondages
    }

    public function view(?User $user, Poll $poll): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('create polls');
    }

    public function update(User $user, Poll $poll): bool
    {
        // Admin ou moderator
        if ($user->hasRole(['admin', 'moderator'])) {
            return true;
        }

        // Le créateur
        return $user->can('edit own polls')
            && $user->id === $poll->created_by;
    }

    public function delete(User $user, Poll $poll): bool
    {
        // Admin ou moderator
        if ($user->hasRole(['admin', 'moderator'])) {
            return true;
        }

        // Le créateur
        return $user->can('delete own polls')
            && $user->id === $poll->created_by;
    }

    public function vote(User $user, Poll $poll): bool
    {
        // Vérifier la permission
        if (!$user->can('vote polls')) {
            return false;
        }

        // Vérifier si le sondage est actif
        if (!$poll->isActive()) {
            return false;
        }

        // Vérifier si pas déjà voté
        return true;
    }
}
