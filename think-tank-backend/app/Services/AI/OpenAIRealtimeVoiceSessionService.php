<?php

namespace App\Services\AI;

use App\Contracts\AI\RealtimeVoiceSessionServiceContract;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OpenAIRealtimeVoiceSessionService implements RealtimeVoiceSessionServiceContract
{
    private string $baseUrl;

    private int $timeout;

    private bool $enabled;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.voice.realtime.url', ''), '/');
        $this->timeout = (int) config('services.voice.realtime.timeout', 20);
        $this->enabled = (bool) config('services.voice.realtime.enabled', false);
    }

    public function capabilities(): array
    {
        if (!$this->isEnabled()) {
            return [
                'available' => false,
                'provider' => 'none',
                'transport' => 'webrtc',
                'model' => (string) config('services.voice.realtime.model', 'gpt-realtime'),
                'voice' => (string) config('services.voice.realtime.voice', 'verse'),
                'web_search_available' => false,
            ];
        }

        try {
            $response = Http::acceptJson()
                ->timeout(min(10, $this->timeout))
                ->get("{$this->baseUrl}/v1/realtime/capabilities");

            if (!$response->successful()) {
                return [
                    'available' => false,
                    'provider' => 'openai',
                    'transport' => 'webrtc',
                    'model' => (string) config('services.voice.realtime.model', 'gpt-realtime'),
                    'voice' => (string) config('services.voice.realtime.voice', 'verse'),
                    'web_search_available' => false,
                ];
            }

            return (array) $response->json();
        } catch (\Throwable $exception) {
            Log::warning('Realtime voice capabilities failed', [
                'message' => $exception->getMessage(),
            ]);

            return [
                'available' => false,
                'provider' => 'openai',
                'transport' => 'webrtc',
                'model' => (string) config('services.voice.realtime.model', 'gpt-realtime'),
                'voice' => (string) config('services.voice.realtime.voice', 'verse'),
                'web_search_available' => false,
            ];
        }
    }

    public function createSession(array $options = []): array
    {
        $this->assertEnabled();

        if ((bool) ($options['search_web'] ?? false)) {
            throw new RuntimeException('Le mode OpenAI Realtime ne prend pas en charge la recherche web vérifiée de Nora.');
        }

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->post("{$this->baseUrl}/v1/realtime/session", [
                    'assistant_context' => is_array($options['assistant_context'] ?? null) ? $options['assistant_context'] : null,
                    'seed_message' => isset($options['seed_message']) ? trim((string) $options['seed_message']) : null,
                ]);

            if (!$response->successful()) {
                throw new RuntimeException(
                    (string) ($response->json('detail') ?? $response->json('message') ?? 'La session vocale temps réel a échoué.'),
                );
            }

            return (array) $response->json();
        } catch (\Throwable $exception) {
            Log::error('Realtime voice session creation failed', [
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException(
                $exception->getMessage() !== '' ? $exception->getMessage() : 'Le service vocal temps réel est indisponible.',
                0,
                $exception,
            );
        }
    }

    private function isEnabled(): bool
    {
        $provider = (string) config('services.voice.realtime.provider', '');
        $openAiKey = trim((string) env('OPENAI_API_KEY', ''));

        return $this->enabled
            && $this->baseUrl !== ''
            && (
                $provider === 'openai'
                || ($provider === 'auto' && $openAiKey !== '')
            );
    }

    private function assertEnabled(): void
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('Le sidecar vocal temps réel est désactivé.');
        }
    }
}
