<?php

namespace App\Services\Notifications;

use App\Contracts\Notifications\NotificationQueryServiceContract;
use App\Models\Notification;

class NotificationQueryService implements NotificationQueryServiceContract
{
    public function paginateForUser(int $userId, ?string $filter, int $perPage): array
    {
        $query = Notification::query()->where('user_id', $userId);

        if ($filter === 'unread') {
            $query->unread();
        }

        $notifications = $query->latest()->paginate($perPage);
        $unreadCount = $filter === 'unread'
            ? $notifications->total()
            : Notification::query()
                ->where('user_id', $userId)
                ->unread()
                ->count();

        return [
            'notifications' => $notifications,
            'unread_count' => $unreadCount,
        ];
    }
}