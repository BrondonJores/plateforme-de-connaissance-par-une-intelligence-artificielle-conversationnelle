<?php

namespace Tests\Feature\AI;

use App\Contracts\AI\AIConversationServiceContract;
use App\Contracts\AI\ChatGenerationServiceContract;
use App\Contracts\AI\WebSearchServiceContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AIControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_chat_passes_local_web_search_options_and_returns_sources(): void
    {
        $user = $this->createUser([], ['use ai assistant']);
        Sanctum::actingAs($user);

        $conversations = $this->createMock(AIConversationServiceContract::class);
        $conversations->expects($this->once())
            ->method('sendMessage')
            ->with(
                $user->id,
                'Trouve-moi la documentation officielle',
                null,
                [],
                [
                    'web_search' => [
                        'enabled' => true,
                        'allowed_domains' => ['docs.ollama.com'],
                        'max_results' => 2,
                        'max_uses' => 2,
                    ],
                ],
            )
            ->willReturn([
                'message' => 'Réponse générée',
                'response' => 'Réponse sourcée',
                'session_id' => 'session-docs',
                'sources' => [
                    [
                        'url' => 'https://docs.ollama.com',
                        'title' => 'Documentation Ollama',
                    ],
                ],
                'web_search' => [
                    'available' => true,
                    'requested' => true,
                    'used' => true,
                ],
            ]);

        $this->app->instance(AIConversationServiceContract::class, $conversations);

        $this->postJson('/api/v1/ai/chat', [
            'message' => 'Trouve-moi la documentation officielle',
            'search_web' => true,
            'search_domains' => ['docs.ollama.com'],
            'search_max_results' => 2,
        ])
            ->assertOk()
            ->assertJson([
                'message' => 'Réponse générée',
                'response' => 'Réponse sourcée',
                'session_id' => 'session-docs',
                'web_search' => [
                    'available' => true,
                    'requested' => true,
                    'used' => true,
                ],
            ])
            ->assertJsonPath('sources.0.url', 'https://docs.ollama.com');
    }

    public function test_capabilities_expose_real_chat_and_web_search_readiness(): void
    {
        config()->set('services.gemma.model', 'gemma2:2b');
        config()->set('services.haystack.enabled', true);

        $user = $this->createUser([], ['use ai assistant']);
        Sanctum::actingAs($user);

        $chat = $this->createMock(ChatGenerationServiceContract::class);
        $chat->method('isEnabled')->willReturn(true);
        $chat->method('supportsWebSearch')->willReturn(true);

        $webSearch = $this->createMock(WebSearchServiceContract::class);
        $webSearch->method('isEnabled')->willReturn(true);

        $this->app->instance(ChatGenerationServiceContract::class, $chat);
        $this->app->instance(WebSearchServiceContract::class, $webSearch);

        $this->getJson('/api/v1/ai/capabilities')
            ->assertOk()
            ->assertJson([
                'chat' => [
                    'available' => true,
                    'model' => 'gemma2:2b',
                ],
                'web_search' => [
                    'provider' => 'haystack+searxng',
                    'configured' => true,
                    'ready' => true,
                    'available' => true,
                ],
            ]);
    }

    public function test_chat_rejects_non_whitelisted_assistant_context_kinds(): void
    {
        $user = $this->createUser([], ['use ai assistant']);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/ai/chat', [
            'message' => 'Présente-moi cet événement.',
            'context' => [
                'assistant_context' => [
                    'kind' => 'event',
                    'resourceId' => 42,
                ],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['context.assistant_context.kind']);
    }
}
