<?php

namespace App\Contracts\Notifications;

use App\Models\Notification;

interface NotificationManagementServiceContract
{
    public function markAsRead(Notification $notification): void;

    public function markAllAsRead(int $userId): void;

    public function delete(Notification $notification): void;

    public function deleteAll(int $userId): void;
}