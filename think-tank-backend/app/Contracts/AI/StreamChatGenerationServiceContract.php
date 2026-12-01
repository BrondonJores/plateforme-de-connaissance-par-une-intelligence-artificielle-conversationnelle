<?php

namespace App\Contracts\AI;

interface StreamChatGenerationServiceContract extends ChatGenerationServiceContract
{
    public function streamChatResponse(
        array $messages,
        callable $onChunk,
        ?string $system = null,
        int $maxTokens = 1024,
        array $options = [],
    ): array;
}