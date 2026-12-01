<?php

namespace App\Services;

use App\Contracts\AI\StreamChatGenerationServiceContract;
use App\Models\ForumTopic;
use App\Models\Publication;
use App\Models\Tag;
use App\Support\AI\AssistantSystemPrompt;

class GemmaRAGService
{
    public function __construct(private readonly StreamChatGenerationServiceContract $chat)
    {
    }

    public function searchContext(string $query): string
    {
        $context = '';

        $publications = Publication::query()
            ->where('title', 'ilike', "%{$query}%")
            ->orWhere('abstract', 'ilike', "%{$query}%")
            ->orWhere('content', 'ilike', "%{$query}%")
            ->limit(5)
            ->get(['title', 'abstract']);

        if ($publications->isNotEmpty()) {
            $context .= "Publications pertinentes:\n";
            foreach ($publications as $publication) {
                $context .= "- {$publication->title}: {$publication->abstract}\n";
            }
            $context .= "\n";
        }

        $topics = ForumTopic::query()
            ->where('title', 'ilike', "%{$query}%")
            ->orWhere('description', 'ilike', "%{$query}%")
            ->limit(5)
            ->get(['title', 'description']);

        if ($topics->isNotEmpty()) {
            $context .= "Topics pertinents:\n";
            foreach ($topics as $topic) {
                $context .= "- {$topic->title}: {$topic->description}\n";
            }
            $context .= "\n";
        }

        $tags = Tag::query()
            ->where('name', 'ilike', "%{$query}%")
            ->limit(10)
            ->get(['name']);

        if ($tags->isNotEmpty()) {
            $context .= "Tags:\n";
            $context .= implode(', ', $tags->pluck('name')->all()) . "\n";
        }

        return $context;
    }

    public function chatWithRAG(string $userMessage, callable $onChunk, array $history = []): void
    {
        $dbContext = $this->searchContext($userMessage);
        $systemPrompt = AssistantSystemPrompt::thinkTank();

        if ($dbContext !== '') {
            $systemPrompt .= "\n\nContexte interne récupéré avant la réponse :\n{$dbContext}\n\nUtilise ce contexte interne si pertinent, et indique quand il ne suffit pas.";
        }

        $messages = $this->normalizeHistory($history);
        $messages[] = [
            'role' => 'user',
            'content' => $userMessage,
        ];

        $this->chat->streamChatResponse($messages, $onChunk, $systemPrompt);
    }

    private function normalizeHistory(array $history): array
    {
        $messages = [];

        foreach ($history as $message) {
            if (!is_array($message)) {
                continue;
            }

            $role = $message['role'] ?? null;
            $content = $message['content'] ?? null;

            if (!in_array($role, ['user', 'assistant'], true) || !is_string($content) || trim($content) === '') {
                continue;
            }

            $messages[] = [
                'role' => $role,
                'content' => trim($content),
            ];
        }

        return $messages;
    }
}