<?php

namespace App\Contracts\Events;

use App\Models\Event;

interface EventManagementServiceContract
{
    public function create(array $attributes, int $organizerId): Event;

    public function update(Event $event, array $attributes): Event;

    public function register(Event $event, int $userId): Event;

    public function unregister(Event $event, int $userId): void;
}