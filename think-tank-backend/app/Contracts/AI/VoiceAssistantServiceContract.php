<?php

namespace App\Contracts\AI;

use Illuminate\Http\UploadedFile;

interface VoiceAssistantServiceContract
{
    public function capabilities(): array;

    public function canTranscribe(): bool;

    public function canSynthesize(): bool;

    public function transcribe(UploadedFile $audio, array $options = []): array;

    public function synthesize(string $text, array $options = []): array;
}
