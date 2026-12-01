<?php

namespace Tests\Feature\AI;

use App\Contracts\AI\AssistantKnowledgeServiceContract;
use App\Contracts\AI\StreamChatGenerationServiceContract;
use App\Support\AI\AssistantSystemPrompt;
use App\Support\AI\StreamConversationMetadata;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AIStreamControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_stream_uses_the_unified_ollama_contract_streams_the_response_and_stores_metadata(): void
    {
        $user = $this->createUser([], ['use ai assistant']);
        $this->actingAs($user);
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $stream = $this->createMock(StreamChatGenerationServiceContract::class);
        $stream->method('isEnabled')->willReturn(true);
        $stream->expects($this->once())
            ->method('streamChatResponse')
            ->with(
                [
                    ['role' => 'assistant', 'content' => 'Contexte précédent'],
                    ['role' => 'user', 'content' => 'Question actuelle'],
                ],
                $this->callback(fn ($callback) => is_callable($callback)),
                $this->callback(fn (string $prompt) => str_contains($prompt, AssistantSystemPrompt::THINK_TANK) && str_contains($prompt, 'Contexte temporel fiable')),
                1024,
                [
                    'web_search' => [
                        'enabled' => true,
                        'allowed_domains' => ['docs.ollama.com'],
                        'max_results' => 2,
                        'max_uses' => 2,
                        'verification_required' => false,
                    ],
                ],
            )
            ->willReturnCallback(function (array $messages, callable $onChunk): array {
                $onChunk('Bonjour ');
                $onChunk('depuis Ollama');

                return [
                    'text' => 'Bonjour depuis Ollama',
                    'assistant_content' => [
                        ['type' => 'text', 'text' => 'Bonjour depuis Ollama'],
                    ],
                    'sources' => [
                        ['url' => 'https://docs.ollama.com', 'title' => 'Documentation Ollama'],
                    ],
                    'usage' => ['eval_count' => 12],
                    'web_search_used' => true,
                ];
            });

        $this->app->instance(StreamChatGenerationServiceContract::class, $stream);

        $response = $this->post('/ai/stream', [
            'message' => 'Question actuelle',
            'history' => [
                ['role' => 'assistant', 'content' => 'Contexte précédent'],
            ],
            'request_id' => 'stream-1',
            'search_web' => true,
            'search_domains' => ['docs.ollama.com'],
            'search_max_results' => 2,
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'text/plain; charset=utf-8');
        $this->assertSame('Bonjour depuis Ollama', $response->streamedContent());

        $stored = Cache::get(StreamConversationMetadata::cacheKey($user->id, 'stream-1'));
        $this->assertIsArray($stored);
        $this->assertTrue($stored['web_search_used']);
        $this->assertSame('https://docs.ollama.com', $stored['sources'][0]['url']);
    }

    public function test_public_api_stream_requires_authentication(): void
    {
        $stream = $this->createMock(StreamChatGenerationServiceContract::class);
        $stream->method('isEnabled')->willReturn(true);
        $stream->expects($this->never())->method('streamChatResponse');

        $this->app->instance(StreamChatGenerationServiceContract::class, $stream);

        $this->postJson('/api/v1/assistant/stream', [
            'message' => 'Who is concerned?',
            'request_id' => 'guest-stream-1',
            'search_web' => true,
        ])->assertUnauthorized();
    }

    public function test_public_api_stream_metadata_requires_authentication(): void
    {
        $stream = $this->createMock(StreamChatGenerationServiceContract::class);
        $stream->method('isEnabled')->willReturn(true);
        $stream->expects($this->never())->method('streamChatResponse');

        $this->app->instance(StreamChatGenerationServiceContract::class, $stream);

        $this->getJson('/api/v1/assistant/stream/guest-stream-isolated/metadata')
            ->assertUnauthorized();
    }

    public function test_stream_automatically_enables_web_search_for_current_external_facts(): void
    {
        $user = $this->createUser([], ['use ai assistant']);
        Sanctum::actingAs($user);

        $stream = $this->createMock(StreamChatGenerationServiceContract::class);
        $stream->method('isEnabled')->willReturn(true);
        $stream->expects($this->once())
            ->method('streamChatResponse')
            ->with(
                $this->anything(),
                $this->callback(fn ($callback) => is_callable($callback)),
                $this->isType('string'),
                1024,
                $this->callback(function (array $options): bool {
                    return data_get($options, 'web_search.enabled') === true;
                }),
            )
            ->willReturnCallback(function (array $messages, callable $onChunk): array {
                $onChunk('Paul Biya');

                return [
                    'text' => 'Paul Biya',
                    'sources' => [
                        ['url' => 'https://www.prc.cm/fr/', 'title' => 'Présidence de la République du Cameroun'],
                    ],
                    'usage' => [],
                    'web_search_used' => true,
                ];
            });

        $this->app->instance(StreamChatGenerationServiceContract::class, $stream);

        $response = $this->postJson('/api/v1/assistant/stream', [
            'message' => 'C’est qui le président du Cameroun ?',
            'request_id' => 'guest-stream-current-fact',
            'search_web' => false,
        ]);

        $response->assertOk();
        $this->assertSame('Paul Biya', $response->streamedContent());
    }

    public function test_stream_strict_external_verification_uses_the_current_message_only(): void
    {
        $user = $this->createUser([], ['use ai assistant']);
        Sanctum::actingAs($user);

        $stream = $this->createMock(StreamChatGenerationServiceContract::class);
        $stream->method('isEnabled')->willReturn(true);
        $stream->expects($this->once())
            ->method('streamChatResponse')
            ->with(
                $this->anything(),
                $this->callback(fn ($callback) => is_callable($callback)),
                $this->isType('string'),
                1024,
                $this->callback(function (array $options): bool {
                    return data_get($options, 'web_search.verification_required') === false
                        && data_get($options, 'web_search.enabled') === false;
                }),
            )
            ->willReturnCallback(function (array $messages, callable $onChunk): array {
                $onChunk('Merci.');

                return [
                    'text' => 'Merci.',
                    'sources' => [],
                    'usage' => [],
                    'web_search_used' => false,
                ];
            });

        $this->app->instance(StreamChatGenerationServiceContract::class, $stream);

        $response = $this->postJson('/api/v1/assistant/stream', [
            'message' => 'Merci.',
            'history' => [
                ['role' => 'user', 'content' => 'Qui est le président du Cameroun ?'],
            ],
            'request_id' => 'guest-stream-no-history-leak',
            'search_web' => false,
        ]);

        $response->assertOk();
        $this->assertSame('Merci.', $response->streamedContent());
    }

    public function test_stream_requires_the_ai_permission(): void
    {
        $user = $this->createUser();
        $this->actingAs($user);
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->post('/ai/stream', [
            'message' => 'Question actuelle',
        ]);

        $response->assertForbidden();
    }

    public function test_stream_returns_service_unavailable_when_ollama_streaming_is_disabled(): void
    {
        $user = $this->createUser([], ['use ai assistant']);
        $this->actingAs($user);
        $this->withoutMiddleware(VerifyCsrfToken::class);

        $stream = $this->createMock(StreamChatGenerationServiceContract::class);
        $stream->method('isEnabled')->willReturn(false);
        $stream->expects($this->never())->method('streamChatResponse');

        $this->app->instance(StreamChatGenerationServiceContract::class, $stream);

        $this->post('/ai/stream', [
            'message' => 'Question actuelle',
        ])
            ->assertStatus(503)
            ->assertJson([
                'message' => 'Le service de streaming IA est indisponible',
            ]);
    }

    public function test_stream_uses_a_direct_internal_reply_without_calling_the_model(): void
    {
        $user = $this->createUser([], ['use ai assistant']);
        Sanctum::actingAs($user);

        $stream = $this->createMock(StreamChatGenerationServiceContract::class);
        $stream->method('isEnabled')->willReturn(true);
        $stream->expects($this->never())->method('streamChatResponse');
        $this->app->instance(StreamChatGenerationServiceContract::class, $stream);

        $knowledge = $this->createMock(AssistantKnowledgeServiceContract::class);
        $knowledge->method('buildContext')->willReturn('Experts publics autorisés : ...');
        $knowledge->method('shouldUseWebSearch')->willReturn(false);
        $knowledge->method('buildDirectReply')->willReturn('Voici cet expert issu de nos données internes.');
        $this->app->instance(AssistantKnowledgeServiceContract::class, $knowledge);

        $response = $this->postJson('/api/v1/assistant/stream', [
            'message' => 'Présente-moi cet expert.',
            'assistant_context' => [
                'kind' => 'expert',
                'resourceId' => 12,
            ],
            'request_id' => 'direct-expert-1',
        ]);

        $response->assertOk();
        $this->assertSame(
            'Voici cet expert issu de nos données internes.',
            $response->streamedContent(),
        );

        $this->getJson('/api/v1/assistant/stream/direct-expert-1/metadata')
            ->assertOk()
            ->assertJson([
                'request_id' => 'direct-expert-1',
                'web_search_used' => false,
                'model' => 'internal-public-data',
            ]);
    }
}
