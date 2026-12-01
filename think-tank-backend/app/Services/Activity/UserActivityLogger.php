<?php

namespace App\Services\Activity;

use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserActivityLogger
{
    public function log(
        ?User $user,
        string $actionType,
        ?string $targetType = null,
        ?int $targetId = null,
        ?Request $request = null,
    ): ?UserActivityLog {
        if (!$user instanceof User) {
            return null;
        }

        $actionType = trim(Str::lower($actionType));
        if ($actionType === '') {
            return null;
        }

        return UserActivityLog::query()->create([
            'user_id' => $user->id,
            'action_type' => $actionType,
            'target_type' => $this->normalizeTargetType($targetType),
            'target_id' => $targetId,
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ]);
    }

    private function normalizeTargetType(?string $targetType): ?string
    {
        if (!is_string($targetType)) {
            return null;
        }

        $normalized = trim(Str::lower($targetType));

        return $normalized !== '' ? Str::limit($normalized, 50, '') : null;
    }
}
