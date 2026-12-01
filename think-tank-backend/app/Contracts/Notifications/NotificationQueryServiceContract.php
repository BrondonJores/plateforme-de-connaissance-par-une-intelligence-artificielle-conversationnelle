<?php

namespace App\Contracts\Notifications;

interface NotificationQueryServiceContract
{
    public function paginateForUser(int $userId, ?string $filter, int $perPage): array;
}