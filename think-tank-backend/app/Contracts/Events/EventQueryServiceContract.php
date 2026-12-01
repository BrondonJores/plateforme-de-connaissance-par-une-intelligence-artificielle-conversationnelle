<?php

namespace App\Contracts\Events;

use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EventQueryServiceContract
{
    public function paginate(array $filters, int $perPage, ?int $userId): LengthAwarePaginator;

    public function upcoming(int $perPage, ?int $userId): LengthAwarePaginator;

    public function searchPublic(?string $term, int $perPage = 6): LengthAwarePaginator;

    public function findForDisplay(Event $event, ?int $userId): Event;
}