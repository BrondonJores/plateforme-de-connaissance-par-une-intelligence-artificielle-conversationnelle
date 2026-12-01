<?php

namespace Tests\Feature\AI;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantVoiceControllerTest extends TestCase
{
    public function test_public_voice_capabilities_are_exposed(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.voice.realtime.enabled', true);
        config()->set('services.voice.realtime.url', 'http://realtime-voice:8000');

        Http::fake([
            'http://haystack:8000/v1/voice/capabilities' => Http::response([
                'voice' => [
                    'available' => true,
                    'mode' => 'pipeline',
                ],
                'speech_to_text' => [
                    'available' => true,
                    'provider' => 'whisper.cpp',
                ],
                'text_to_speech' => [
                    'available' => true,
                    'provider' => 'piper',
                    'voice' => 'fr_FR-upmc-medium',
                    'available_voices' => ['fr_FR-upmc-medium', 'fr_FR-siwis-medium'],
                ],
            ]),
            'http://realtime-voice:8000/v1/realtime/capabilities' => Http::response([
                'available' => true,
                'provider' => 'openai',
                'transport' => 'webrtc',
                'model' => 'gpt-realtime',
                'voice' => 'verse',
            ]),
        ]);

        $this->getJson('/api/v1/assistant/voice/capabilities')
            ->assertOk()
            ->assertJson([
                'voice' => [
                    'available' => true,
                    'mode' => 'pipeline',
                ],
                'speech_to_text' => [
                    'available' => true,
                    'provider' => 'whisper.cpp',
                ],
                'text_to_speech' => [
                    'available' => true,
                    'provider' => 'piper',
                    'voice' => 'fr_FR-upmc-medium',
                    'available_voices' => ['fr_FR-upmc-medium', 'fr_FR-siwis-medium'],
                ],
                'realtime' => [
                    'available' => true,
                    'provider' => 'openai',
                    'transport' => 'webrtc',
                    'model' => 'gpt-realtime',
                    'voice' => 'verse',
                    'web_search_available' => false,
                ],
            ]);
    }

    public function test_realtime_session_returns_service_unavailable_when_sidecar_is_not_configured(): void
    {
        config()->set('services.voice.realtime.enabled', false);

        $this->postJson('/api/v1/assistant/voice/realtime/session', [])
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Le sidecar vocal temps réel est désactivé.',
            ]);
    }

    public function test_openai_realtime_session_rejects_verified_web_search_requests(): void
    {
        config()->set('services.voice.realtime.enabled', true);
        config()->set('services.voice.realtime.provider', 'openai');
        config()->set('services.voice.realtime.url', 'http://realtime-voice:8000');
        putenv('OPENAI_API_KEY=test-key');
        $_ENV['OPENAI_API_KEY'] = 'test-key';
        $_SERVER['OPENAI_API_KEY'] = 'test-key';

        $this->postJson('/api/v1/assistant/voice/realtime/session', [
            'seed_message' => 'Qui est le président du Cameroun ?',
            'search_web' => true,
            'search_max_results' => 5,
        ])
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Le mode OpenAI Realtime ne prend pas en charge la recherche web vérifiée de Nora.',
            ]);
    }

    public function test_realtime_session_is_exposed(): void
    {
        config()->set('services.voice.realtime.enabled', true);
        config()->set('services.voice.realtime.url', 'http://realtime-voice:8000');

        Http::fake([
            'http://realtime-voice:8000/v1/realtime/session' => Http::response([
                'client_secret' => [
                    'value' => 'ek_test_123',
                    'expires_at' => 1_800_000_000,
                ],
                'session' => [
                    'model' => 'gpt-realtime',
                    'voice' => 'verse',
                ],
                'transport' => 'webrtc',
            ]),
        ]);

        $this->postJson('/api/v1/assistant/voice/realtime/session', [
            'seed_message' => 'Bonjour',
        ])
            ->assertOk()
            ->assertJson([
                'client_secret' => [
                    'value' => 'ek_test_123',
                ],
                'session' => [
                    'model' => 'gpt-realtime',
                    'voice' => 'verse',
                ],
                'transport' => 'webrtc',
            ]);
    }

    public function test_livekit_local_realtime_session_is_exposed(): void
    {
        config()->set('services.voice.realtime.enabled', true);
        config()->set('services.voice.realtime.provider', 'livekit-local');
        config()->set('services.voice.realtime.livekit.ws_url', 'ws://livekit:7880');
        config()->set('services.voice.realtime.livekit.api_key', 'devkey');
        config()->set('services.voice.realtime.livekit.api_secret', 'secret');
        config()->set('services.voice.realtime.livekit.room_prefix', 'assistant');
        config()->set('services.voice.realtime.livekit.token_ttl_seconds', 600);

        $response = $this->postJson('/api/v1/assistant/voice/realtime/session', [
            'seed_message' => 'Bonjour',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('provider', 'livekit-local')
            ->assertJsonPath('transport', 'webrtc')
            ->assertJsonPath('ws_url', 'ws://livekit:7880')
            ->assertJsonPath('web_search_available', true);

        $this->assertIsString($response->json('token'));
        $this->assertIsString($response->json('room'));
        $this->assertIsString($response->json('identity'));
    }

    public function test_transcribe_returns_service_unavailable_when_local_stt_is_not_configured(): void
    {
        config()->set('services.haystack.enabled', false);

        $file = UploadedFile::fake()->createWithContent('question.webm', 'fake-audio');

        $this->post('/api/v1/assistant/voice/transcribe', [
            'audio' => $file,
        ], [
            'Accept' => 'application/json',
        ])
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Le sidecar vocal Haystack est désactivé.',
            ]);
    }

    public function test_transcribe_accepts_common_browser_audio_formats(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');

        Http::fake([
            'http://haystack:8000/v1/voice/transcribe' => Http::response([
                'transcript' => 'Bonjour',
                'language' => 'fr',
                'provider' => 'whisper.cpp',
            ]),
        ]);

        $file = UploadedFile::fake()->createWithContent('question.oga', 'fake-audio');

        $this->post('/api/v1/assistant/voice/transcribe', [
            'audio' => $file,
        ], [
            'Accept' => 'application/json',
        ])
            ->assertOk()
            ->assertJson([
                'transcript' => 'Bonjour',
                'language' => 'fr',
                'provider' => 'whisper.cpp',
            ]);
    }

    public function test_synthesize_returns_service_unavailable_when_local_tts_is_not_configured(): void
    {
        config()->set('services.haystack.enabled', false);

        $this->postJson('/api/v1/assistant/voice/synthesize', [
            'text' => 'Bonjour depuis la synthèse.',
        ])
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Le sidecar vocal Haystack est désactivé.',
            ]);
    }

    public function test_synthesize_rejects_unknown_voice(): void
    {
        config()->set('services.voice.tts.available_voices', ['fr_FR-upmc-medium', 'fr_FR-siwis-medium']);

        $this->postJson('/api/v1/assistant/voice/synthesize', [
            'text' => 'Bonjour depuis la synthèse.',
            'voice' => 'does-not-exist',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['voice']);
    }
}
