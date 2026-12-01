<?php

namespace App\Contracts\AI;

interface RealtimeVoiceSessionServiceContract
{
    public function capabilities(): array;

    public function createSession(array $options = []): array;
}
