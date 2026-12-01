<?php

namespace App\Contracts\AI;

interface AssistantKnowledgeServiceContract
{
    public function buildContext(string $message, array $history = [], array $assistantContext = []): string;

    public function buildDirectReply(string $message, array $history = [], array $assistantContext = []): ?string;

    public function shouldUseWebSearch(string $message, array $history = [], array $assistantContext = [], bool $requested = false): bool;
}
