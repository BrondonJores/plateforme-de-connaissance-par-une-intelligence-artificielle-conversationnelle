<?php

namespace Tests\Unit\Services\AI;

use App\Contracts\AI\ChatGenerationServiceContract;
use App\Models\AIConversation;
use App\Models\User;
use App\Services\AI\AIConversationService;
use App\Support\AI\AssistantSystemPrompt;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AIConversationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_the_prompt_from_history_and_stores_the_response(): void
    {
        Carbon::setTestNow('2026-03-20 15:00:00');

        try {
            $user = User::factory()->create();

            AIConversation::query()->create([
                'user_id' => $user->id,
                'session_id' => 'session-42',
                'message' => 'Ancienne question',
                'response' => 'Ancienne réponse',
                'context' => ['source' => 'history'],
            ]);

            $generator = $this->createMock(ChatGenerationServiceContract::class);
            $generator->method('supportsWebSearch')->willReturn(false);
            $generator->expects($this->once())
                ->method('generateChatResponse')
                ->with(
                    $this->callback(function (array $messages): bool {
                        return $messages === [
                            ['role' => 'user', 'content' => 'Ancienne question'],
                            ['role' => 'assistant', 'content' => 'Ancienne réponse'],
                            ['role' => 'user', 'content' => 'Nouvelle question'],
                        ];
                    }),
                    $this->callback(fn (string $prompt): bool => str_contains($prompt, AssistantSystemPrompt::THINK_TANK) && str_contains($prompt, '2026-03-20')),
                    1024,
                    $this->callback(fn (array $options): bool => data_get($options, 'web_search.enabled') === false)
                )
                ->willReturn([
                    'text' => 'Réponse finale',
                    'assistant_content' => [
                        ['type' => 'text', 'text' => 'Réponse finale'],
                    ],
                    'sources' => [],
                    'web_search_used' => false,
                ]);

            $service = new AIConversationService($generator);

            $result = $service->sendMessage(
                $user->id,
                'Nouvelle question',
                'session-42',
                [
                    'assistant_context' => [
                        'kind' => 'publication',
                        'resourceId' => 8,
                        'intent' => 'overview',
                    ],
                    'topic' => 'tests',
                ],
            );

            $this->assertSame('Réponse générée', $result['message']);
            $this->assertSame('Réponse finale', $result['response']);
            $this->assertSame('session-42', $result['session_id']);
            $this->assertDatabaseHas('ai_conversations', [
                'user_id' => $user->id,
                'session_id' => 'session-42',
                'message' => 'Nouvelle question',
                'response' => 'Réponse finale',
            ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_it_reuses_assistant_content_and_stores_web_sources_when_search_is_requested(): void
    {
        Carbon::setTestNow('2026-03-20 15:00:00');

        try {
            $user = User::factory()->create();

            AIConversation::query()->create([
                'user_id' => $user->id,
                'session_id' => 'session-web',
                'message' => 'Ancienne question',
                'response' => 'Ancienne réponse sourcée',
                'context' => [
                    '__assistant_content' => [
                        [
                            'type' => 'text',
                            'text' => 'Ancienne réponse sourcée',
                            'citations' => [
                                [
                                    'type' => 'web_search_result_location',
                                    'url' => 'https://docs.anthropic.com',
                                    'title' => 'Documentation Anthropic',
                                    'cited_text' => 'Ancienne réponse sourcée',
                                ],
                            ],
                        ],
                    ],
                ],
            ]);

            $generator = $this->createMock(ChatGenerationServiceContract::class);
            $generator->method('supportsWebSearch')->willReturn(true);
            $generator->expects($this->once())
                ->method('generateChatResponse')
                ->with(
                    $this->callback(function (array $messages): bool {
                        return ($messages[1]['content'][0]['text'] ?? null) === 'Ancienne réponse sourcée';
                    }),
                    $this->callback(fn (string $prompt): bool => str_contains($prompt, AssistantSystemPrompt::THINK_TANK) && str_contains($prompt, '2026-03-20')),
                    1024,
                    [
                        'web_search' => [
                            'enabled' => true,
                            'allowed_domains' => ['docs.anthropic.com'],
                            'max_uses' => 2,
                        ],
                    ],
                )
                ->willReturn([
                    'text' => 'Réponse enrichie',
                    'assistant_content' => [
                        ['type' => 'text', 'text' => 'Réponse enrichie'],
                    ],
                    'sources' => [
                        [
                            'url' => 'https://docs.anthropic.com',
                            'title' => 'Documentation Anthropic',
                            'cited_text' => 'Réponse enrichie',
                        ],
                    ],
                    'usage' => ['input_tokens' => 10],
                    'web_search_used' => true,
                ]);

            $service = new AIConversationService($generator);

            $result = $service->sendMessage(
                $user->id,
                'Nouvelle question',
                'session-web',
                [
                    'assistant_context' => [
                        'kind' => 'publication',
                        'resourceId' => 8,
                        'intent' => 'overview',
                    ],
                    'topic' => 'tests',
                ],
                [
                    'web_search' => [
                        'enabled' => true,
                        'allowed_domains' => ['https://docs.anthropic.com/'],
                        'max_uses' => 2,
                    ],
                ],
            );

            $this->assertTrue($result['web_search']['available']);
            $this->assertTrue($result['web_search']['requested']);
            $this->assertTrue($result['web_search']['used']);
            $this->assertSame('https://docs.anthropic.com', $result['sources'][0]['url']);

            $storedConversation = AIConversation::query()->latest('id')->firstOrFail();
            $this->assertSame('publication', $storedConversation->context['assistant_context']['kind']);
            $this->assertSame(8, $storedConversation->context['assistant_context']['resourceId']);
            $this->assertArrayNotHasKey('topic', $storedConversation->context);
            $this->assertTrue($storedConversation->context['__web_search']['used']);
            $this->assertSame('https://docs.anthropic.com', $storedConversation->context['__web_search']['sources'][0]['url']);
            $this->assertSame('Réponse enrichie', $storedConversation->context['__assistant_content'][0]['text']);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_it_returns_conversation_history_in_chronological_order_with_sources(): void
    {
        $user = User::factory()->create();

        $older = AIConversation::query()->create([
            'user_id' => $user->id,
            'session_id' => 'session-chronologique',
            'message' => 'Question 1',
            'response' => 'Réponse 1',
            'context' => [
                '__web_search' => [
                    'requested' => false,
                    'used' => false,
                    'sources' => [],
                ],
            ],
        ]);
        $older->forceFill([
            'created_at' => now()->subMinutes(2),
            'updated_at' => now()->subMinutes(2),
        ])->saveQuietly();

        $newer = AIConversation::query()->create([
            'user_id' => $user->id,
            'session_id' => 'session-chronologique',
            'message' => 'Question 2',
            'response' => 'Réponse 2',
            'context' => [
                '__web_search' => [
                    'requested' => true,
                    'used' => true,
                    'sources' => [
                        [
                            'url' => 'https://docs.anthropic.com',
                            'title' => 'Documentation Anthropic',
                        ],
                    ],
                ],
            ],
        ]);
        $newer->forceFill([
            'created_at' => now()->subMinute(),
            'updated_at' => now()->subMinute(),
        ])->saveQuietly();

        $service = new AIConversationService($this->createMock(ChatGenerationServiceContract::class));

        $history = $service->conversationHistory($user->id, 'session-chronologique');

        $this->assertCount(2, $history);
        $this->assertSame($older->id, $history[0]['id']);
        $this->assertSame('Question 1', $history[0]['message']);
        $this->assertSame($newer->id, $history[1]['id']);
        $this->assertSame('Question 2', $history[1]['message']);
        $this->assertTrue($history[1]['web_search']['used']);
        $this->assertSame('https://docs.anthropic.com', $history[1]['sources'][0]['url']);
    }
}
