<?php

namespace App\Services\AI;

use App\Contracts\AI\VoiceAssistantServiceContract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class HaystackVoiceAssistantService implements VoiceAssistantServiceContract
{
    private string $baseUrl;
    private int $timeout;
    private bool $enabled;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.haystack.url', ''), '/');
        $this->timeout = (int) config('services.haystack.timeout', 180);
        $this->enabled = (bool) config('services.haystack.enabled', false);
    }

    public function capabilities(): array
    {
        if (!$this->isEnabled()) {
            return [
                'voice' => [
                    'available' => false,
                    'mode' => 'pipeline',
                ],
                'speech_to_text' => [
                    'available' => false,
                    'provider' => 'none',
                ],
                'text_to_speech' => [
                    'available' => false,
                    'provider' => 'none',
                    'voice' => (string) config('services.voice.tts.voice', 'default'),
                    'available_voices' => array_values((array) config('services.voice.tts.available_voices', [])),
                    'streaming' => false,
                ],
            ];
        }

        try {
            $response = Http::acceptJson()
                ->timeout(min(10, $this->timeout))
                ->get("{$this->baseUrl}/v1/voice/capabilities");

            if (!$response->successful()) {
                return [
                    'voice' => [
                        'available' => false,
                        'mode' => 'pipeline',
                    ],
                ];
            }

            $payload = (array) $response->json();
            $payload['text_to_speech']['available_voices'] = array_values((array) data_get(
                $payload,
                'text_to_speech.available_voices',
                config('services.voice.tts.available_voices', []),
            ));

            return $payload;
        } catch (\Throwable $exception) {
            Log::warning('Haystack voice capabilities failed', [
                'message' => $exception->getMessage(),
            ]);

            return [
                'voice' => [
                    'available' => false,
                    'mode' => 'pipeline',
                ],
                'text_to_speech' => [
                    'available' => false,
                    'provider' => 'none',
                    'voice' => (string) config('services.voice.tts.voice', 'default'),
                    'available_voices' => array_values((array) config('services.voice.tts.available_voices', [])),
                    'streaming' => false,
                ],
            ];
        }
    }

    public function canTranscribe(): bool
    {
        return (bool) data_get($this->capabilities(), 'speech_to_text.available', false);
    }

    public function canSynthesize(): bool
    {
        return (bool) data_get($this->capabilities(), 'text_to_speech.available', false);
    }

    public function transcribe(UploadedFile $audio, array $options = []): array
    {
        $this->assertEnabled();

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->attach(
                    'audio',
                    file_get_contents($audio->getRealPath()) ?: '',
                    $audio->getClientOriginalName() ?: 'assistant-input.webm',
                )
                ->post("{$this->baseUrl}/v1/voice/transcribe", [
                    'language' => (string) ($options['language'] ?? config('services.voice.stt.language', 'fr-FR')),
                ]);

            if (!$response->successful()) {
                throw new RuntimeException(
                    (string) ($response->json('detail') ?? $response->json('message') ?? 'La transcription vocale a échoué.'),
                );
            }

            return (array) $response->json();
        } catch (\Throwable $exception) {
            Log::error('Haystack voice transcription failed', [
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException(
                $exception->getMessage() !== '' ? $exception->getMessage() : 'La transcription vocale locale n’est pas encore configurée.',
                0,
                $exception,
            );
        }
    }

    public function synthesize(string $text, array $options = []): array
    {
        $this->assertEnabled();

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->post("{$this->baseUrl}/v1/voice/synthesize", [
                    'text' => trim($text),
                    'voice' => (string) ($options['voice'] ?? config('services.voice.tts.voice', 'default')),
                ]);

            if (!$response->successful()) {
                throw new RuntimeException(
                    (string) ($response->json('detail') ?? $response->json('message') ?? 'La synthèse vocale a échoué.'),
                );
            }

            return (array) $response->json();
        } catch (\Throwable $exception) {
            Log::error('Haystack voice synthesis failed', [
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException(
                $exception->getMessage() !== '' ? $exception->getMessage() : 'La synthèse vocale locale n’est pas encore configurée.',
                0,
                $exception,
            );
        }
    }

    private function isEnabled(): bool
    {
        return $this->enabled && $this->baseUrl !== '';
    }

    private function assertEnabled(): void
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('Le sidecar vocal Haystack est désactivé.');
        }
    }
}
