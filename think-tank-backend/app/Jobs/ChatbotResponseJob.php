<?php

namespace App\Jobs;

use App\Contracts\AI\ChatGenerationServiceContract;
use App\Models\AIConversation;
use App\Support\AI\AssistantSystemPrompt;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ChatbotResponseJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 120;

    public function __construct(
        public int $userId,
        public string $sessionId,
        public string $userMessage,
        public array $history = [],
    ) {
    }

    public function handle(ChatGenerationServiceContract $chatService): void
    {
        if (! $chatService->isEnabled()) {
            Log::info('ChatbotResponseJob skipped because the chat service is disabled', [
                'user_id' => $this->userId,
                'session_id' => $this->sessionId,
            ]);

            return;
        }

        try {
            $response = $chatService->generateChatResponse(
                $this->buildMessages(),
                AssistantSystemPrompt::thinkTank(),
                1024,
            );

            AIConversation::create([
                'user_id' => $this->userId,
                'session_id' => $this->sessionId,
                'message' => $this->userMessage,
                'response' => $response['text'],
                'context' => [
                    'history_length' => count($this->history),
                    'model' => $response['model'] ?? config('services.gemma.model'),
                    '__web_search' => [
                        'available' => $chatService->supportsWebSearch(),
                        'requested' => false,
                        'used' => (bool) ($response['web_search_used'] ?? false),
                        'sources' => array_values($response['sources'] ?? []),
                    ],
                    '__assistant_content' => is_array($response['assistant_content'] ?? null)
                        ? $response['assistant_content']
                        : [
                            ['type' => 'text', 'text' => $response['text']],
                        ],
                ],
            ]);
        } catch (\Throwable $exception) {
            Log::error('ChatbotResponseJob failed', [
                'error' => $exception->getMessage(),
                'user_id' => $this->userId,
                'session_id' => $this->sessionId,
            ]);
        }
    }

    private function buildMessages(): array
    {
        $messages = [];

        foreach ($this->history as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            if (isset($entry['role'], $entry['content'])) {
                $messages[] = [
                    'role' => (string) $entry['role'],
                    'content' => $entry['content'],
                ];

                continue;
            }

            if (! empty($entry['message'])) {
                $messages[] = [
                    'role' => 'user',
                    'content' => (string) $entry['message'],
                ];
            }

            if (! empty($entry['response'])) {
                $messages[] = [
                    'role' => 'assistant',
                    'content' => (string) $entry['response'],
                ];
            }
        }

        $messages[] = [
            'role' => 'user',
            'content' => $this->userMessage,
        ];

        return $messages;
    }
}
