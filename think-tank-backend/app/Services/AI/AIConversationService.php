<?php

namespace App\Services\AI;

use App\Contracts\AI\AIConversationServiceContract;
use App\Contracts\AI\AssistantKnowledgeServiceContract;
use App\Contracts\AI\ChatGenerationServiceContract;
use App\Models\AIConversation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AIConversationService implements AIConversationServiceContract
{
    public function __construct(
        private readonly ChatGenerationServiceContract $generator,
        private readonly ?AssistantKnowledgeServiceContract $knowledge = null,
        private readonly ?AssistantRequestPlanner $planner = null,
    ) {
    }

    public function sendMessage(
        int $userId,
        string $message,
        ?string $sessionId = null,
        array $context = [],
        array $options = [],
    ): array {
        $sessionId ??= Str::uuid()->toString();
        $sanitizedContext = $this->sanitizeClientContext($context);
        $history = $this->recentHistory($userId, $sessionId);
        $historyMessages = $this->historyMessages($history);
        $assistantContext = is_array($sanitizedContext['assistant_context'] ?? null)
            ? $sanitizedContext['assistant_context']
            : [];
        $searchOptions = $this->normalizeSearchOptions($options['web_search'] ?? []);
        $plan = $this->planner()->plan(
            $message,
            $historyMessages,
            $assistantContext,
            $searchOptions['enabled'],
        );
        $searchOptions['enabled'] = (bool) $plan['web_enabled'];
        $directReply = $plan['direct_reply'] ?? null;

        if (is_string($directReply) && trim($directReply) !== '') {
            AIConversation::create([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'message' => $message,
                'response' => $directReply,
                'context' => $this->buildStoredContext($sanitizedContext, [], [
                    'available' => $this->generator->supportsWebSearch(),
                    'requested' => false,
                    'used' => false,
                    'sources' => [],
                ]),
            ]);

            return [
                'message' => 'Réponse générée',
                'response' => $directReply,
                'session_id' => $sessionId,
                'sources' => [],
                'web_search' => [
                    'available' => $this->generator->supportsWebSearch(),
                    'requested' => false,
                    'used' => false,
                ],
            ];
        }

        $response = $this->generator->generateChatResponse(
            $this->buildMessages($history, $message),
            (string) ($plan['system_prompt'] ?? null),
            1024,
            [
                'web_search' => $searchOptions,
            ],
        );

        $webSearch = [
            'available' => $this->generator->supportsWebSearch(),
            'requested' => (bool) $plan['web_enabled'],
            'used' => (bool) ($response['web_search_used'] ?? false),
            'sources' => array_values($response['sources'] ?? []),
        ];

        AIConversation::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'message' => $message,
            'response' => $response['text'],
            'context' => $this->buildStoredContext($sanitizedContext, $response, $webSearch),
        ]);

        return [
            'message' => 'Réponse générée',
            'response' => $response['text'],
            'session_id' => $sessionId,
            'sources' => $webSearch['sources'],
            'web_search' => [
                'available' => $webSearch['available'],
                'requested' => $webSearch['requested'],
                'used' => $webSearch['used'],
            ],
        ];
    }

    public function conversationHistory(int $userId, string $sessionId): array
    {
        return $this->historyQuery($userId, $sessionId)
            ->orderByDesc('created_at')
            ->limit(100)
            ->get()
            ->reverse()
            ->values()
            ->map(function (AIConversation $conversation) {
                return [
                    'id' => $conversation->id,
                    'message' => $conversation->message,
                    'response' => $conversation->response,
                    'sources' => data_get($conversation->context, '__web_search.sources', []),
                    'web_search' => [
                        'requested' => (bool) data_get($conversation->context, '__web_search.requested', false),
                        'used' => (bool) data_get($conversation->context, '__web_search.used', false),
                    ],
                    'created_at' => $conversation->created_at->format('Y-m-d H:i:s'),
                ];
            })
            ->all();
    }

    private function recentHistory(int $userId, string $sessionId): Collection
    {
        return $this->historyQuery($userId, $sessionId)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get()
            ->reverse()
            ->values();
    }

    private function historyQuery(int $userId, string $sessionId): Builder
    {
        return AIConversation::query()
            ->where('session_id', $sessionId)
            ->where('user_id', $userId);
    }

    private function buildMessages(Collection $history, string $message): array
    {
        $messages = $this->historyMessages($history);
        $messages[] = [
            'role' => 'user',
            'content' => $message,
        ];

        return $messages;
    }

    private function historyMessages(Collection $history): array
    {
        $messages = [];

        foreach ($history as $conversation) {
            $messages[] = [
                'role' => 'user',
                'content' => $conversation->message,
            ];

            $assistantContent = data_get($conversation->context, '__assistant_content');
            if (is_array($assistantContent) && $assistantContent !== []) {
                $messages[] = [
                    'role' => 'assistant',
                    'content' => $assistantContent,
                ];

                continue;
            }

            if (!empty($conversation->response)) {
                $messages[] = [
                    'role' => 'assistant',
                    'content' => $conversation->response,
                ];
            }
        }

        return $messages;
    }

    private function normalizeSearchOptions(array $search): array
    {
        $allowedDomains = collect($search['allowed_domains'] ?? [])
            ->filter(fn ($domain) => is_string($domain) && trim($domain) !== '')
            ->map(fn (string $domain) => preg_replace('#^https?://#i', '', trim($domain)) ?? trim($domain))
            ->map(fn (string $domain) => rtrim($domain, '/'))
            ->filter(fn (string $domain) => $domain !== '' && !str_contains($domain, ' '))
            ->values()
            ->take(10)
            ->all();

        $maxUses = (int) ($search['max_uses'] ?? 3);
        $maxUses = max(1, min(10, $maxUses));

        return [
            'enabled' => (bool) ($search['enabled'] ?? false),
            'allowed_domains' => $allowedDomains,
            'max_uses' => $maxUses,
        ];
    }

    private function planner(): AssistantRequestPlanner
    {
        return $this->planner ?? new AssistantRequestPlanner($this->knowledgeService());
    }

    private function knowledgeService(): AssistantKnowledgeServiceContract
    {
        if ($this->knowledge instanceof AssistantKnowledgeServiceContract) {
            return $this->knowledge;
        }

        return new AssistantKnowledgeService(
            $this->generator,
            app(\App\Contracts\Publications\PublicationQueryServiceContract::class),
            app(\App\Contracts\Events\EventQueryServiceContract::class),
            app(\App\Contracts\Users\UserDirectoryServiceContract::class),
        );
    }

    private function buildStoredContext(array $context, array $response, array $webSearch): array
    {
        $storedContext = $context;
        $storedContext['__web_search'] = $webSearch;

        if (isset($response['assistant_content']) && is_array($response['assistant_content'])) {
            $storedContext['__assistant_content'] = $response['assistant_content'];
        }

        if (isset($response['usage']) && is_array($response['usage']) && $response['usage'] !== []) {
            $storedContext['__usage'] = $response['usage'];
        }

        return $storedContext;
    }

    private function sanitizeClientContext(array $context): array
    {
        $assistantContext = is_array($context['assistant_context'] ?? null)
            ? $this->sanitizeAssistantContext($context['assistant_context'])
            : [];

        return $assistantContext !== []
            ? ['assistant_context' => $assistantContext]
            : [];
    }

    private function sanitizeAssistantContext(array $assistantContext): array
    {
        $kind = is_string($assistantContext['kind'] ?? null)
            ? trim($assistantContext['kind'])
            : '';

        if (!in_array($kind, ['publication', 'publications', 'expert', 'experts'], true)) {
            return [];
        }

        $sanitized = [
            'kind' => $kind,
        ];

        if (isset($assistantContext['resourceId']) && is_numeric($assistantContext['resourceId'])) {
            $resourceId = (int) $assistantContext['resourceId'];
            if ($resourceId > 0) {
                $sanitized['resourceId'] = $resourceId;
            }
        }

        if (is_string($assistantContext['intent'] ?? null)) {
            $intent = trim($assistantContext['intent']);
            if ($intent !== '') {
                $sanitized['intent'] = Str::limit($intent, 50, '');
            }
        }

        return $sanitized;
    }
}
