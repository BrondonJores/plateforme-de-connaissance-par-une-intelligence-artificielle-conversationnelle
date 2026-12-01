<?php

namespace App\Policies;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Auth\Access\Response;
class PublicationPolicy
{
    /**
     * Voir les publications
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view publications');
    }

    /**
     * Voir une publication spécifique
     */
    public function view(?User $user, Publication $publication): bool
    {
        // Les publications publiées sont visibles par tous
        if ($publication->status === 'published') {
            return true;
        }

        // Les brouillons seulement par l'auteur ou admin/moderator
        if ($user) {
            return $user->id === $publication->author_id
                || $user->can('edit all publications');
        }

        return false;
    }

    /**
     * Créer une publication
     */
    public function create(User $user): bool
    {
        return $user->can('create publications');
    }

    /**
     * Modifier une publication
     */
    public function update(User $user, Publication $publication): bool
    {
        // Admin ou moderator peuvent tout modifier
        if ($user->can('edit all publications')) {
            return true;
        }

        // L'auteur peut modifier sa propre publication
        return $user->can('edit own publications')
            && $user->id === $publication->author_id;
    }

    /**
     * Supprimer une publication
     */
    public function delete(User $user, Publication $publication): bool
    {
        // Admin ou moderator peuvent tout supprimer
        if ($user->can('delete all publications')) {
            return true;
        }

        // L'auteur peut supprimer sa propre publication
        return $user->can('delete own publications')
            && $user->id === $publication->author_id;
    }

    /**
     * Publier une publication
     */
    public function publish(User $user, Publication $publication): bool
    {
        return $user->can('publish publications');
    }
}
