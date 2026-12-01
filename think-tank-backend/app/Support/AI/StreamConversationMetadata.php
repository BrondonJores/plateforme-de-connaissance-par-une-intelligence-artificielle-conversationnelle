<?php

namespace App\Support\AI;

use Illuminate\Support\Facades\Cache;

final class StreamConversationMetadata
{
    private function __construct()
    {
    }

    public static function put(
        int $userId,
        ?string $requestId,
        array $metadata,
        int $ttlSeconds = 600,
        ?string $guestScope = null,
    ): void
    {
        if (!is_string($requestId) || trim($requestId) === '') {
            return;
        }

        Cache::put(self::cacheKey($userId, $requestId, $guestScope), $metadata, now()->addSeconds($ttlSeconds));
    }

    public static function pull(int $userId, ?string $requestId, ?string $guestScope = null): array
    {
        if (!is_string($requestId) || trim($requestId) === '') {
            return [];
        }

        $metadata = Cache::pull(self::cacheKey($userId, $requestId, $guestScope), []);

        return is_array($metadata) ? $metadata : [];
    }

    public static function cacheKey(int $userId, string $requestId, ?string $guestScope = null): string
    {
        return 'ai-stream-metadata:' . self::audienceKey($userId, $guestScope) . ':' . md5($requestId);
    }

    private static function audienceKey(int $userId, ?string $guestScope = null): string
    {
        if ($userId > 0) {
            return (string) $userId;
        }

        $scope = is_string($guestScope) ? trim($guestScope) : '';

        return 'guest:' . ($scope !== '' ? $scope : 'anonymous');
    }
}
