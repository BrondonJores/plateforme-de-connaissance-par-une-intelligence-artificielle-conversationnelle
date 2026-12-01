<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function viewAny(?User $user): bool
    {
        return true; // Tout le monde peut voir les événements
    }

    public function view(?User $user, Event $event): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->can('create events');
    }

    public function update(User $user, Event $event): bool
    {
        // Admin ou moderator peuvent tout modifier
        if ($user->can('edit all events')) {
            return true;
        }

        // L'organisateur peut modifier son événement
        return $user->can('edit own events')
            && $user->id === $event->organizer_id;
    }

    public function delete(User $user, Event $event): bool
    {
        // Admin ou moderator peuvent tout supprimer
        if ($user->can('delete all events')) {
            return true;
        }

        // L'organisateur peut supprimer son événement
        return $user->can('delete own events')
            && $user->id === $event->organizer_id;
    }

    public function register(User $user, Event $event): bool
    {
        // Vérifier si l'utilisateur a la permission
        if (!$user->can('register events')) {
            return false;
        }

        // Vérifier si l'événement n'est pas complet
        if ($event->isFull()) {
            return false;
        }

        // Vérifier si pas déjà inscrit
        return !$event->participants()->where('user_id', $user->id)->exists();
    }
}
