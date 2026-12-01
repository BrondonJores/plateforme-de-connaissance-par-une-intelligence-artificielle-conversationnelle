<?php

namespace App\Livewire;

use App\Contracts\AI\ChatGenerationServiceContract;
use App\Contracts\AI\WebSearchServiceContract;
use App\Models\AIConversation;
use App\Support\AI\StreamConversationMetadata;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;

class AIChatbot extends Component
{
    public string $message = '';

    public array $messages = [];

    public array $recentSessions = [];

    public string $sessionId;

    public bool $isLoading = false;

    public bool $webSearchConfigured = false;

    public bool $webSearchAvailable = false;

    public bool $useWebSearch = false;

    public int $searchMaxResults = 5;

    public string $modelLabel = '';

    public string $referenceTimestamp = '';

    public string $webSearchEndpoint = '';

    public function mount(): void
    {
        $this->modelLabel = $this->normalizeModelLabel((string) config('services.assistant.name', 'Nora'));
        $defaultMaxResults = max(1, min(10, (int) config('services.web_search.max_results', 5)));
        $this->searchMaxResults = max(1, min(10, (int) session('ai_chat_search_max_results', $defaultMaxResults)));

        $this->sessionId = (string) session('ai_chat_session', Str::uuid()->toString());
        session(['ai_chat_session' => $this->sessionId]);

        $this->referenceTimestamp = now()->timezone(config('app.timezone', 'UTC'))->format('Y-m-d H:i');
        $this->webSearchEndpoint = (string) config('services.haystack.url', '');

        $this->syncWebSearchState();
        $this->loadHistory();
        $this->loadRecentSessions();
    }

    public function getConversationPreviewProperty(): string
    {
        $firstUserMessage = collect($this->messages)->firstWhere('role', 'user');

        return Str::limit((string) ($firstUserMessage['content'] ?? 'Nouvelle conversation'), 52);
    }

    public function getExchangeCountProperty(): int
    {
        return count(array_filter(
            $this->messages,
            static fn (array $message): bool => ($message['role'] ?? null) === 'user',
        ));
    }

    public function getMessageCountProperty(): int
    {
        return count($this->messages);
    }

    public function getWebSearchStatusLabelProperty(): string
    {
        if (!$this->webSearchConfigured) {
            return 'Recherche web non configurée';
        }

        return $this->webSearchAvailable ? 'Recherche web opérationnelle' : 'Recherche web hors ligne';
    }

    public function getWebSearchHintProperty(): string
    {
        if (!$this->webSearchConfigured) {
            return 'Activez HAYSTACK_ENABLED et WEB_SEARCH_ENABLED, définissez HAYSTACK_URL et SEARXNG_URL puis démarrez les services.';
        }

        if ($this->webSearchAvailable) {
            return 'Le sidecar Haystack répond correctement et peut appeler SearXNG puis lire les pages avant synthèse.';
        }

        $endpoint = $this->webSearchEndpoint !== '' ? $this->webSearchEndpoint : 'le sidecar configuré';

        return "Laravel ne joint pas {$endpoint}. Vérifiez le conteneur Haystack, puis la connectivité SearXNG et Ollama.";
    }

    public function updatedSearchMaxResults(mixed $value): void
    {
        $this->searchMaxResults = max(1, min(10, (int) $value));

        session(['ai_chat_search_max_results' => $this->searchMaxResults]);
    }

    public function toggleWebSearch(): void
    {
        if (!$this->webSearchAvailable) {
            Notification::make()
                ->title($this->webSearchConfigured ? 'Recherche web hors ligne' : 'Recherche web non configurée')
                ->body($this->webSearchHint)
                ->warning()
                ->send();

            $this->useWebSearch = false;

            return;
        }

        $this->useWebSearch = !$this->useWebSearch;

        session(['ai_chat_search_web' => $this->useWebSearch]);
    }

    public function refreshWebSearchStatus(): void
    {
        $this->referenceTimestamp = now()->timezone(config('app.timezone', 'UTC'))->format('Y-m-d H:i');
        $this->syncWebSearchState(true);

        Notification::make()
            ->title($this->webSearchAvailable ? 'Recherche web prête' : $this->webSearchStatusLabel)
            ->body($this->webSearchHint)
            ->{$this->webSearchAvailable ? 'success' : 'warning'}()
            ->send();
    }

    public function usePrompt(string $prompt): void
    {
        $this->message = trim($prompt);

        $this->dispatch('focus-composer');
    }

    public function switchSession(string $sessionId): void
    {
        $sessionId = trim($sessionId);

        if ($sessionId === '' || $sessionId === $this->sessionId) {
            return;
        }

        $exists = AIConversation::query()
            ->where('user_id', auth()->id())
            ->where('session_id', $sessionId)
            ->exists();

        if (!$exists) {
            return;
        }

        $this->sessionId = $sessionId;
        $this->message = '';
        $this->isLoading = false;

        session([
            'ai_chat_session' => $this->sessionId,
            'ai_chat_search_web' => $this->useWebSearch,
            'ai_chat_search_max_results' => $this->searchMaxResults,
        ]);

        $this->loadHistory();
        $this->loadRecentSessions();
        $this->dispatch('message-complete');
        $this->dispatch('focus-composer');
    }

    public function startNewConversation(): void
    {
        $this->resetConversationState();
        $this->loadRecentSessions();

        $this->dispatch('focus-composer');
    }

    protected function loadHistory(): void
    {
        $conversations = AIConversation::query()
            ->where('session_id', $this->sessionId)
            ->where('user_id', auth()->id())
            ->orderBy('created_at')
            ->get();

        $this->messages = [];

        foreach ($conversations as $conversation) {
            $context = is_array($conversation->context) ? $conversation->context : [];
            $requestedWebSearch = (bool) data_get($context, '__web_search.requested', data_get($context, 'web_search', false));
            $usedWebSearch = (bool) data_get($context, '__web_search.used', false);
            $sources = array_values((array) data_get($context, '__web_search.sources', []));
            $model = $this->normalizeModelLabel((string) data_get($context, 'model', $this->modelLabel));

            $this->messages[] = [
                'role' => 'user',
                'content' => $conversation->message,
                'timestamp' => $conversation->created_at->format('H:i'),
            ];

            if (!empty($conversation->response)) {
                $this->messages[] = [
                    'role' => 'assistant',
                    'content' => $conversation->response,
                    'timestamp' => $conversation->created_at->format('H:i'),
                    'web_search' => $requestedWebSearch,
                    'web_search_requested' => $requestedWebSearch,
                    'web_search_used' => $usedWebSearch,
                    'sources_count' => count($sources),
                    'sources' => $sources,
                    'model' => $model,
                ];
            }
        }
    }

    protected function loadRecentSessions(): void
    {
        if (!auth()->check()) {
            $this->recentSessions = [];

            return;
        }

        $conversations = AIConversation::query()
            ->where('user_id', auth()->id())
            ->latest('created_at')
            ->limit(120)
            ->get();

        $this->recentSessions = $conversations
            ->groupBy('session_id')
            ->map(function ($items, string $sessionId): array {
                $latest = $items->first();
                $oldest = $items->last();
                $titleSeed = trim((string) ($oldest?->message ?: $latest?->message ?: 'Nouvelle conversation'));
                $previewSeed = trim((string) ($latest?->response ?: $latest?->message ?: ''));
                $webSearchUsed = $items->contains(
                    fn (AIConversation $conversation): bool => (bool) data_get($conversation->context, '__web_search.used', false),
                );

                return [
                    'session_id' => $sessionId,
                    'title' => Str::limit($titleSeed !== '' ? $titleSeed : 'Nouvelle conversation', 44),
                    'preview' => Str::limit($previewSeed, 84),
                    'updated_at' => $latest?->created_at?->format('d/m H:i') ?? '',
                    'turn_count' => $items->count(),
                    'web_search_used' => $webSearchUsed,
                    'is_active' => $sessionId === $this->sessionId,
                ];
            })
            ->take(12)
            ->values()
            ->all();
    }

    public function send(): void
    {
        if ($this->isLoading) {
            return;
        }

        if (trim($this->message) === '') {
            return;
        }

        $userMessage = trim($this->message);
        $requestId = Str::uuid()->toString();
        $this->message = '';
        $this->isLoading = true;

        $this->messages[] = [
            'role' => 'user',
            'content' => $userMessage,
            'timestamp' => now()->format('H:i'),
        ];

        $this->dispatch('message-sent');

        $history = array_slice($this->messages, -6);
        $assistantIndex = count($this->messages);

        $this->messages[] = [
            'role' => 'assistant',
            'content' => '',
            'timestamp' => now()->format('H:i'),
            'streaming' => true,
            'web_search' => $this->useWebSearch,
            'web_search_requested' => $this->useWebSearch,
            'web_search_used' => false,
            'sources_count' => 0,
            'sources' => [],
            'model' => $this->modelLabel,
            'request_id' => $requestId,
        ];

        $this->dispatch(
            'start-streaming',
            message: $userMessage,
            history: $history,
            assistantIndex: $assistantIndex,
            requestId: $requestId,
            searchWeb: $this->useWebSearch,
            searchMaxResults: $this->searchMaxResults,
        );
    }

    #[On('finish-stream')]
    public function finishStream(string $userMessage, string $fullResponse, ?string $requestId = null): void
    {
        $assistantIndex = count($this->messages) - 1;
        $metadata = StreamConversationMetadata::pull((int) auth()->id(), $requestId);
        $sources = array_values(is_array($metadata['sources'] ?? null) ? $metadata['sources'] : []);
        $webSearchUsed = (bool) ($metadata['web_search_used'] ?? false);
        $usage = is_array($metadata['usage'] ?? null) ? $metadata['usage'] : [];
        $model = $this->normalizeModelLabel((string) ($metadata['model'] ?? $this->modelLabel));

        if (isset($this->messages[$assistantIndex])) {
            unset($this->messages[$assistantIndex]['streaming']);
            unset($this->messages[$assistantIndex]['request_id']);
            $this->messages[$assistantIndex]['content'] = $fullResponse;
            $this->messages[$assistantIndex]['web_search'] = $this->useWebSearch;
            $this->messages[$assistantIndex]['web_search_requested'] = $this->useWebSearch;
            $this->messages[$assistantIndex]['web_search_used'] = $webSearchUsed;
            $this->messages[$assistantIndex]['sources'] = $sources;
            $this->messages[$assistantIndex]['sources_count'] = count($sources);
            $this->messages[$assistantIndex]['model'] = $model;
        }

        $this->isLoading = false;

        $context = [
            'model' => $model,
            'web_search' => $this->useWebSearch,
            '__web_search' => [
                'available' => $this->webSearchAvailable,
                'requested' => $this->useWebSearch,
                'used' => $webSearchUsed,
                'sources' => $sources,
            ],
            '__assistant_content' => [
                ['type' => 'text', 'text' => $fullResponse],
            ],
        ];

        if ($this->useWebSearch) {
            $context['search_max_results'] = $this->searchMaxResults;
        }

        if ($usage !== []) {
            $context['__usage'] = $usage;
        }

        try {
            AIConversation::create([
                'user_id' => auth()->id(),
                'session_id' => $this->sessionId,
                'message' => $userMessage,
                'response' => $fullResponse,
                'context' => $context,
            ]);
        } catch (\Throwable $exception) {
            Log::error('Conversation save failed', ['error' => $exception->getMessage()]);
        }

        $this->loadRecentSessions();
        $this->dispatch('message-complete');
    }

    public function clearChat(): void
    {
        AIConversation::query()
            ->where('session_id', $this->sessionId)
            ->where('user_id', auth()->id())
            ->delete();

        $this->resetConversationState();
        $this->loadRecentSessions();

        Notification::make()
            ->title('Conversation effacée')
            ->success()
            ->send();

        $this->dispatch('focus-composer');
    }

    public function render(): View
    {
        return view('livewire.a-i-chatbot');
    }

    private function syncWebSearchState(bool $refresh = false): void
    {
        /** @var WebSearchServiceContract $webSearch */
        $webSearch = app(WebSearchServiceContract::class);
        /** @var ChatGenerationServiceContract $chat */
        $chat = app(ChatGenerationServiceContract::class);

        $this->webSearchConfigured = $chat->isEnabled()
            && (bool) config('services.haystack.enabled', false)
            && $webSearch->isEnabled();
        $this->webSearchAvailable = $this->webSearchConfigured && $chat->supportsWebSearch();
        $this->webSearchEndpoint = (string) config('services.haystack.url', '');

        $storedPreference = session()->has('ai_chat_search_web')
            ? (bool) session('ai_chat_search_web')
            : $this->webSearchAvailable;

        $this->useWebSearch = $this->webSearchAvailable && $storedPreference;

        if (!session()->has('ai_chat_search_web') && $this->webSearchAvailable) {
            session(['ai_chat_search_web' => true]);
        }
    }

    private function resetConversationState(): void
    {
        $this->messages = [];
        $this->message = '';
        $this->isLoading = false;
        $this->sessionId = Str::uuid()->toString();

        session([
            'ai_chat_session' => $this->sessionId,
            'ai_chat_search_web' => $this->useWebSearch,
            'ai_chat_search_max_results' => $this->searchMaxResults,
        ]);
    }

    private function normalizeModelLabel(string $label): string
    {
        $label = trim($label);

        if ($label === '') {
            return (string) config('services.assistant.name', 'Nora');
        }

        return preg_match('/^gemma/i', $label) === 1
            ? (string) config('services.assistant.name', 'Nora')
            : $label;
    }
}
