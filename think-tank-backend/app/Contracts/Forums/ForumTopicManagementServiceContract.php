<?php

namespace App\Contracts\Forums;

use App\Models\ForumTopic;

interface ForumTopicManagementServiceContract
{
    public function create(array $attributes, int $creatorId): ForumTopic;

    public function recordView(ForumTopic $topic): ForumTopic;

    public function update(ForumTopic $topic, array $attributes): ForumTopic;

    public function togglePin(ForumTopic $topic): ForumTopic;

    public function delete(ForumTopic $topic): void;
}