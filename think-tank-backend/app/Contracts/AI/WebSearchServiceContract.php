<?php

namespace App\Contracts\AI;

interface WebSearchServiceContract
{
    public function isEnabled(): bool;

    public function isReady(bool $refresh = false): bool;

    public function search(string $query, array $options = []): array;
}