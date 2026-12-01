<?php

namespace App\Contracts\AI;

interface AIConversationServiceContract
{
    public function sendMessage(int $userId, string $message, ?string $sessionId = null, array $context = [], array $options = []): array;

    public function conversationHistory(int $userId, string $sessionId): array;
}