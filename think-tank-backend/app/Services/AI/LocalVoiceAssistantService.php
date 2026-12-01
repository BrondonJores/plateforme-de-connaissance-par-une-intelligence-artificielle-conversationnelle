<?php

namespace App\Services\AI;

use App\Contracts\AI\VoiceAssistantServiceContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class LocalVoiceAssistantService implements VoiceAssistantServiceContract
{
    public function capabilities(): array
    {
        return [
            'voice' => [
                'available' => $this->isEnabled(),
                'mode' => 'pipeline',
            ],
            'speech_to_text' => [
                'available' => $this->canTranscribe(),
                'provider' => (string) config('services.voice.stt.provider', 'none'),
                'language' => (string) config('services.voice.stt.language', 'fr'),
                'max_upload_mb' => (int) config('services.voice.stt.max_upload_mb', 10),
            ],
            'text_to_speech' => [
                'available' => $this->canSynthesize(),
                'provider' => (string) config('services.voice.tts.provider', 'none'),
                'voice' => (string) config('services.voice.tts.voice', 'default'),
                'available_voices' => array_values((array) config('services.voice.tts.available_voices', [])),
                'streaming' => false,
            ],
        ];
    }

    public function canTranscribe(): bool
    {
        return $this->isEnabled()
            && (bool) config('services.voice.stt.enabled', false)
            && trim((string) config('services.voice.stt.provider', '')) !== ''
            && trim((string) config('services.voice.stt.binary', '')) !== ''
            && trim((string) config('services.voice.stt.model', '')) !== '';
    }

    public function canSynthesize(): bool
    {
        return $this->isEnabled()
            && (bool) config('services.voice.tts.enabled', false)
            && trim((string) config('services.voice.tts.provider', '')) !== ''
            && trim((string) config('services.voice.tts.binary', '')) !== ''
            && trim((string) config('services.voice.tts.model', '')) !== '';
    }

    public function transcribe(UploadedFile $audio, array $options = []): array
    {
        if (!$this->canTranscribe()) {
            throw new RuntimeException('La transcription vocale locale n’est pas encore configurée.');
        }

        $provider = (string) config('services.voice.stt.provider');

        if ($provider !== 'whisper.cpp') {
            throw new RuntimeException("Le provider STT [{$provider}] n’est pas encore supporté.");
        }

        $workingDirectory = $this->makeWorkingDirectory('stt');
        $audioPath = $audio->getRealPath();
        $outputBase = $workingDirectory . '/transcript';
        $language = $this->normalizeLanguage((string) ($options['language'] ?? config('services.voice.stt.language', 'fr-FR')));

        $process = new Process([
            (string) config('services.voice.stt.binary'),
            '-m',
            (string) config('services.voice.stt.model'),
            '-f',
            (string) $audioPath,
            '-l',
            $language,
            '-otxt',
            '-of',
            $outputBase,
        ]);

        $this->runProcess($process);

        $transcriptPath = $outputBase . '.txt';
        $transcript = is_file($transcriptPath)
            ? trim((string) file_get_contents($transcriptPath))
            : '';

        return [
            'transcript' => $transcript,
            'language' => $language,
            'duration_ms' => null,
            'provider' => $provider,
            'mime_type' => $audio->getMimeType(),
            'size_bytes' => $audio->getSize(),
        ];
    }

    public function synthesize(string $text, array $options = []): array
    {
        if (!$this->canSynthesize()) {
            throw new RuntimeException('La synthèse vocale locale n’est pas encore configurée.');
        }

        $provider = (string) config('services.voice.tts.provider');

        if ($provider !== 'piper') {
            throw new RuntimeException("Le provider TTS [{$provider}] n’est pas encore supporté.");
        }

        $workingDirectory = $this->makeWorkingDirectory('tts');
        $outputPath = $workingDirectory . '/speech.wav';

        $process = new Process([
            (string) config('services.voice.tts.binary'),
            '--model',
            (string) config('services.voice.tts.model'),
            '--output_file',
            $outputPath,
        ]);
        $process->setInput(trim($text));

        $this->runProcess($process);

        $audio = is_file($outputPath)
            ? file_get_contents($outputPath)
            : false;

        return [
            'audio_url' => null,
            'content_type' => 'audio/wav',
            'audio_base64' => is_string($audio) ? base64_encode($audio) : null,
            'provider' => $provider,
            'voice' => (string) config('services.voice.tts.voice', 'default'),
            'text' => trim($text),
        ];
    }

    private function isEnabled(): bool
    {
        return (bool) config('services.voice.enabled', false);
    }

    private function normalizeLanguage(string $language): string
    {
        $normalized = trim(Str::before($language, '-'));

        return $normalized !== '' ? $normalized : 'fr';
    }

    private function makeWorkingDirectory(string $prefix): string
    {
        $directory = storage_path('app/private/voice/' . $prefix . '-' . Str::uuid()->toString());

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Impossible de préparer le répertoire de travail vocal.');
        }

        return $directory;
    }

    private function runProcess(Process $process): void
    {
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException(
                'Le pipeline vocal local a échoué : ' . trim($process->getErrorOutput() ?: $process->getOutput()),
                previous: new ProcessFailedException($process),
            );
        }
    }
}
