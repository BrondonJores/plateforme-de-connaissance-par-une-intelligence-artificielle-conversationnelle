<?php

namespace App\Contracts\Polls;

use App\Models\Poll;

interface PollManagementServiceContract
{
    public function create(array $attributes, int $creatorId): Poll;

    public function vote(Poll $poll, int $optionId, int $userId): Poll;
}