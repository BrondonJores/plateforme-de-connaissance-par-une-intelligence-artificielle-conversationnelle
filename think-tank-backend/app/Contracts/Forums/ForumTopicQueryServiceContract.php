<?php

namespace App\Contracts\Forums;

use App\Models\ForumTopic;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ForumTopicQueryServiceContract
{
    public function paginate(array $filters, int $perPage): LengthAwarePaginator;

    public function findForDisplay(ForumTopic $topic): ForumTopic;

    public function loadForSummary(ForumTopic $topic): ForumTopic;
}