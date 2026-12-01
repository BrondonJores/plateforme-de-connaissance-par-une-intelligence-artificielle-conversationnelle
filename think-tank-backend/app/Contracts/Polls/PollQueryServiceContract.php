<?php

namespace App\Contracts\Polls;

use App\Models\Poll;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PollQueryServiceContract
{
    public function paginate(?int $userId, array $filters, int $perPage = 15): LengthAwarePaginator;

    public function findForDisplay(Poll $poll, ?int $userId): Poll;

    public function loadResults(Poll $poll): Poll;
}