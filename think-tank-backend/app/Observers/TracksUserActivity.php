<?php

namespace App\Observers;

use App\Models\User;
use App\Models\UserActivityLog;
use App\Services\Activity\UserActivityLogger;
use Illuminate\Database\Eloquent\Model;

class TracksUserActivity
{
    public function created(Model $model): void
    {
        $this->record('create', $model);
    }

    public function updated(Model $model): void
    {
        $this->record('update', $model);
    }

    public function deleted(Model $model): void
    {
        $this->record('delete', $model);
    }

    private function record(string $actionType, Model $model): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        if ($model instanceof UserActivityLog) {
            return;
        }

        $user = auth()->user();
        if (!$user instanceof User) {
            return;
        }

        app(UserActivityLogger::class)->log(
            $user,
            $actionType,
            $this->targetType($model),
            $this->targetId($model),
            request(),
        );
    }

    private function targetType(Model $model): string
    {
        return (string) str($model->getTable())->singular();
    }

    private function targetId(Model $model): ?int
    {
        $key = $model->getKey();

        return is_numeric($key) ? (int) $key : null;
    }
}
