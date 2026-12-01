<?php

namespace App\Services\Events;

use App\Contracts\Events\EventManagementServiceContract;
use App\Models\Event;

class EventManagementService implements EventManagementServiceContract
{
    public function create(array $attributes, int $organizerId): Event
    {
        $event = Event::create([
            ...$attributes,
            'organizer_id' => $organizerId,
        ]);

        return $event->load('organizer')->loadCount('participants');
    }

    public function update(Event $event, array $attributes): Event
    {
        $event->update($attributes);

        return $event->fresh(['organizer', 'participants'])->loadCount('participants');
    }

    public function register(Event $event, int $userId): Event
    {
        $event->participants()->attach($userId, [
            'attendance_status' => 'registered',
        ]);

        $event = $event->fresh(['organizer', 'participants'])->loadCount('participants');
        $event->setAttribute('is_registered', true);

        return $event;
    }

    public function unregister(Event $event, int $userId): void
    {
        $event->participants()->detach($userId);
    }
}