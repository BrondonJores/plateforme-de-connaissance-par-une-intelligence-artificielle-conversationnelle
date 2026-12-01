<?php

namespace Tests\Unit\Jobs;

use App\Contracts\AI\ChatGenerationServiceContract;
use App\Jobs\ChatbotResponseJob;
use App\Models\AIConversation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatbotResponseJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_uses_the_active_chat_stack_and_persists_the_response(): void
    {
        $user = $this->createUser();

        $chat = $this->createMock(ChatGenerationServiceContract::class);
        $chat->expects($this->once())
            ->method('isEnabled')
            ->willReturn(true);
        $chat->expects($this->once())
            ->method('generateChatResponse')
            ->with(
                $this->callback(function (array $messages): bool {
                    return count($messages) === 3
                        && $messages[0]['role'] === 'user'
                        && $messages[1]['role'] === 'assistant'
                        && $messages[2]['content'] === 'Nouvelle question';
                }),
                $this->isType('string'),
                1024,
            )
            ->willReturn([
                'text' => 'Réponse moderne',
                'model' => 'gemma2:2b',
                'assistant_content' => [
                    ['type' => 'text', 'text' => 'Réponse moderne'],
                ],
                'sources' => [
                    ['url' => 'https://example.com/source'],
                ],
                'web_search_used' => true,
            ]);
        $chat->expects($this->once())
            ->method('supportsWebSearch')
            ->willReturn(true);

        $job = new ChatbotResponseJob(
            userId: $user->id,
            sessionId: 'session-job',
            userMessage: 'Nouvelle question',
            history: [
                ['message' => 'Question précédente', 'response' => 'Réponse précédente'],
            ],
        );

        $job->handle($chat);

        $this->assertDatabaseHas('ai_conversations', [
            'user_id' => $user->id,
            'session_id' => 'session-job',
            'message' => 'Nouvelle question',
            'response' => 'Réponse moderne',
        ]);

        $conversation = AIConversation::query()->where('session_id', 'session-job')->firstOrFail();

        $this->assertSame(1, $conversation->context['history_length']);
        $this->assertSame('gemma2:2b', $conversation->context['model']);
        $this->assertTrue($conversation->context['__web_search']['available']);
        $this->assertTrue($conversation->context['__web_search']['used']);
        $this->assertSame('https://example.com/source', $conversation->context['__web_search']['sources'][0]['url']);
    }

    public function test_it_skips_when_the_chat_service_is_disabled(): void
    {
        $user = $this->createUser();

        $chat = $this->createMock(ChatGenerationServiceContract::class);
        $chat->expects($this->once())
            ->method('isEnabled')
            ->willReturn(false);
        $chat->expects($this->never())->method('generateChatResponse');

        $job = new ChatbotResponseJob($user->id, 'session-job', 'Question');
        $job->handle($chat);

        $this->assertDatabaseCount('ai_conversations', 0);
    }
}
