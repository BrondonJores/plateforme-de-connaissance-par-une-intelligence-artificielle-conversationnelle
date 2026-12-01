<?php

namespace App\Policies;

use App\Models\ResearchProject;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ResearchProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view projects');
    }

    public function view(User $user, ResearchProject $project): bool
    {
        return $user->can('view projects');
    }

    public function create(User $user): bool
    {
        return $user->can('create projects');
    }

    public function update(User $user, ResearchProject $project): bool
    {
        // Admin ou moderator peuvent tout modifier
        if ($user->can('edit all projects')) {
            return true;
        }

        // Le coordinateur peut modifier son projet
        return $user->can('edit own projects')
            && $user->id === $project->coordinator_id;
    }

    public function delete(User $user, ResearchProject $project): bool
    {
        // Admin ou moderator peuvent tout supprimer
        if ($user->can('delete all projects')) {
            return true;
        }

        // Le coordinateur peut supprimer son projet
        return $user->can('delete own projects')
            && $user->id === $project->coordinator_id;
    }

    public function manageMembers(User $user, ResearchProject $project): bool
    {
        // Admin ou moderator
        if ($user->can('manage project members')) {
            return true;
        }

        // Le coordinateur du projet
        return $user->id === $project->coordinator_id;
    }
}
