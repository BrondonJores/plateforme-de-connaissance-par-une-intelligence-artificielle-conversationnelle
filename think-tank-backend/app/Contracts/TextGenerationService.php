<?php

namespace App\Contracts;

interface TextGenerationService
{
    public function isEnabled(): bool;

    public function generateText(array $messages, ?string $system = null, int $maxTokens = 1024): string;
}