<?php

namespace App\Services\AI;

use App\Contracts\AI\RealtimeVoiceSessionServiceContract;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PipecatRealtimeVoiceSessionService implements RealtimeVoiceSessionServiceContract
{
    public function capabilities(): array
    {
        return [
            'available' => $this->isEnabled(),
            'provider' => 'pipecat-local',
            'transport' => 'webrtc',
            'mode' => 'room',
            'model' => (string) config('services.assistant.name', 'Nora'),
            'voice' => (string) config('services.voice.tts.voice', 'fr_FR-upmc-medium'),
            'web_search_available' => true,
            'ws_url' => (string) config('services.voice.realtime.livekit.ws_url', 'ws://localhost:7880'),
            'room_prefix' => (string) config('services.voice.realtime.livekit.room_prefix', 'assistant'),
            'agent_identity' => (string) config('services.voice.realtime.livekit.agent_identity', 'nora-live'),
            'pipeline' => [
                'transport' => (string) config('services.voice.realtime.pipecat.transport', 'livekit'),
                'mode' => (string) config('services.voice.realtime.pipecat.mode', 'local-pipeline'),
                'language' => (string) config('services.voice.realtime.pipecat.language', 'fr'),
                'stt_provider' => (string) config('services.voice.realtime.pipecat.stt_provider', 'whisper'),
                'stt_model' => (string) config('services.voice.realtime.pipecat.stt_model', 'base'),
                'tts_provider' => (string) config('services.voice.realtime.pipecat.tts_provider', 'piper'),
                'llm_model' => (string) config('services.gemma.model', 'gemma3:1b'),
            ],
        ];
    }

    public function createSession(array $options = []): array
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('Le service vocal Nora local n’est pas activé.');
        }

        $apiKey = trim((string) config('services.voice.realtime.livekit.api_key', ''));
        $apiSecret = trim((string) config('services.voice.realtime.livekit.api_secret', ''));

        if ($apiKey === '' || $apiSecret === '') {
            throw new RuntimeException('Les clés LiveKit locales sont absentes.');
        }

        $room = $this->buildRoomName();
        $identity = 'web-' . bin2hex(random_bytes(8));
        $issuedAt = time();
        $expiresAt = $issuedAt + max(60, (int) config('services.voice.realtime.livekit.token_ttl_seconds', 3600));
        $metadata = $this->buildMetadata(
            $options['assistant_context'] ?? null,
            $options['seed_message'] ?? null,
            $options['search_web'] ?? false,
            $options['search_max_results'] ?? null,
        );

        $payload = [
            'iss' => $apiKey,
            'sub' => $identity,
            'nbf' => $issuedAt,
            'iat' => $issuedAt,
            'exp' => $expiresAt,
            'metadata' => $metadata,
            'video' => [
                'room' => $room,
                'roomJoin' => true,
                'canPublish' => true,
                'canPublishData' => true,
                'canSubscribe' => true,
            ],
        ];

        $bootstrap = $this->bootstrapPipeline(
            $room,
            $options['assistant_context'] ?? null,
            $options['seed_message'] ?? null,
            $options['search_web'] ?? false,
            $options['search_max_results'] ?? null,
        );

        return [
            'provider' => 'pipecat-local',
            'transport' => 'webrtc',
            'mode' => 'room',
            'model' => (string) config('services.assistant.name', 'Nora'),
            'voice' => (string) config('services.voice.tts.voice', 'fr_FR-upmc-medium'),
            'web_search_available' => true,
            'ws_url' => (string) config('services.voice.realtime.livekit.ws_url', 'ws://localhost:7880'),
            'room' => $room,
            'identity' => $identity,
            'agent_identity' => (string) config('services.voice.realtime.livekit.agent_identity', 'nora-live'),
            'token' => $this->encodeJwt($payload, $apiSecret),
            'expires_at' => $expiresAt,
            'pipeline' => is_array($bootstrap['pipeline'] ?? null) ? $bootstrap['pipeline'] : null,
            'bootstrap_message' => is_string($bootstrap['message'] ?? null) ? $bootstrap['message'] : null,
        ];
    }

    private function isEnabled(): bool
    {
        $provider = (string) config('services.voice.realtime.provider', '');
        $openAiKey = trim((string) env('OPENAI_API_KEY', ''));

        return (bool) config('services.voice.realtime.enabled', false)
            && (bool) config('services.voice.realtime.pipecat.enabled', false)
            && (
                $provider === 'pipecat-local'
                || ($provider === 'auto' && $openAiKey === '')
            );
    }

    private function buildRoomName(): string
    {
        $prefix = trim((string) config('services.voice.realtime.livekit.room_prefix', 'assistant'));

        return ($prefix !== '' ? $prefix : 'assistant') . '-' . bin2hex(random_bytes(6));
    }

    private function buildMetadata(
        mixed $assistantContext,
        mixed $seedMessage,
        mixed $searchWeb,
        mixed $searchMaxResults,
    ): string
    {
        $metadata = [];

        if (is_array($assistantContext) && $assistantContext !== []) {
            $metadata['assistant_context'] = $assistantContext;
        }

        if (is_string($seedMessage) && trim($seedMessage) !== '') {
            $metadata['seed_message'] = trim($seedMessage);
        }

        if ((bool) $searchWeb) {
            $metadata['search_web'] = true;
        }

        if (is_numeric($searchMaxResults) && (int) $searchMaxResults > 0) {
            $metadata['search_max_results'] = max(1, min(10, (int) $searchMaxResults));
        }

        if ($metadata === []) {
            return '';
        }

        return json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
    }

    private function encodeJwt(array $payload, string $secret): string
    {
        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $segments = [
            $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES) ?: '{}'),
            $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'),
        ];

        $signature = hash_hmac('sha256', implode('.', $segments), $secret, true);
        $segments[] = $this->base64UrlEncode($signature);

        return implode('.', $segments);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function bootstrapPipeline(
        string $room,
        mixed $assistantContext,
        mixed $seedMessage,
        mixed $searchWeb,
        mixed $searchMaxResults,
    ): array
    {
        $baseUrl = rtrim((string) config('services.voice.realtime.pipecat.url', ''), '/');

        if ($baseUrl === '') {
            throw new RuntimeException('Le service Pipecat local n’est pas configuré.');
        }

        $response = Http::acceptJson()
            ->timeout((int) config('services.voice.realtime.timeout', 20))
            ->post("{$baseUrl}/v1/session/bootstrap", [
                'room_name' => $room,
                'assistant_context' => is_array($assistantContext) ? $assistantContext : null,
                'seed_message' => is_string($seedMessage) && trim($seedMessage) !== ''
                    ? trim($seedMessage)
                    : null,
                'search_web' => (bool) $searchWeb,
                'search_max_results' => is_numeric($searchMaxResults)
                    ? max(1, min(10, (int) $searchMaxResults))
                    : null,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                (string) ($response->json('detail') ?? $response->json('message') ?? 'Le service vocal Nora local est indisponible.'),
            );
        }

        return (array) $response->json();
    }
}
