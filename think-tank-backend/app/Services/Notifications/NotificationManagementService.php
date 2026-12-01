<?php

namespace App\Services\Notifications;

use App\Contracts\Notifications\NotificationManagementServiceContract;
use App\Models\Notification;

class NotificationManagementService implements NotificationManagementServiceContract
{
    public function markAsRead(Notification $notification): void
    {
        $notification->markAsRead();
    }

    public function markAllAsRead(int $userId): void
    {
        Notification::query()
            ->where('user_id', $userId)
            ->unread()
            ->update(['is_read' => true]);
    }

    public function delete(Notification $notification): void
    {
        $notification->delete();
    }

    public function deleteAll(int $userId): void
    {
        Notification::query()->where('user_id', $userId)->delete();
    }
}