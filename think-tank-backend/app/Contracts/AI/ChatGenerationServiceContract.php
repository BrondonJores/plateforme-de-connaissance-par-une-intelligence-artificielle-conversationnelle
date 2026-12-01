<?php

namespace App\Contracts\AI;

interface ChatGenerationServiceContract
{
    public function isEnabled(): bool;

    public function supportsWebSearch(): bool;

    public function generateChatResponse(array $messages, ?string $system = null, int $maxTokens = 1024, array $options = []): array;
}