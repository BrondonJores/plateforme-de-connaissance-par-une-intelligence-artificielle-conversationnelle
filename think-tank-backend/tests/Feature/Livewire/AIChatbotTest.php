<?php

namespace Tests\Feature\Livewire;

use App\Contracts\AI\ChatGenerationServiceContract;
use App\Contracts\AI\WebSearchServiceContract;
use App\Livewire\AIChatbot;
use App\Models\AIConversation;
use App\Support\AI\StreamConversationMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AIChatbotTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_loads_conversation_history_with_web_search_metadata(): void
    {
        config()->set('services.gemma.model', 'gemma2:2b');
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.web_search.url', 'http://searxng:8080');
        $this->bindChat(true, true);
        $this->bindWebSearch(true, true);

        $user = $this->createUser();
        $this->actingAs($user);

        session(['ai_chat_session' => 'session-history']);

        AIConversation::create([
            'user_id' => $user->id,
            'session_id' => 'session-history',
            'message' => 'Ancienne question',
            'response' => 'Ancienne réponse',
            'context' => [
                'model' => 'gemma2:2b',
                '__web_search' => [
                    'requested' => true,
                    'used' => true,
                    'sources' => [
                        ['url' => 'https://docs.ollama.com'],
                    ],
                ],
            ],
        ]);

        Livewire::test(AIChatbot::class)
            ->assertSet('modelLabel', 'gemma2:2b')
            ->assertSet('webSearchAvailable', true)
            ->assertSet('messages.0.role', 'user')
            ->assertSet('messages.0.content', 'Ancienne question')
            ->assertSet('messages.1.role', 'assistant')
            ->assertSet('messages.1.web_search_requested', true)
            ->assertSet('messages.1.web_search_used', true)
            ->assertSet('messages.1.sources_count', 1)
            ->assertSee('Ancienne réponse');
    }

    public function test_it_lists_recent_sessions_and_can_switch_between_them(): void
    {
        config()->set('services.gemma.model', 'gemma2:2b');
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.web_search.url', 'http://searxng:8080');
        $this->bindChat(true, true);
        $this->bindWebSearch(true, true);

        $user = $this->createUser();
        $this->actingAs($user);

        session(['ai_chat_session' => 'session-alpha']);

        AIConversation::create([
            'user_id' => $user->id,
            'session_id' => 'session-alpha',
            'message' => 'Question alpha',
            'response' => 'Réponse alpha',
            'context' => ['model' => 'gemma2:2b'],
        ]);

        AIConversation::create([
            'user_id' => $user->id,
            'session_id' => 'session-beta',
            'message' => 'Question beta',
            'response' => 'Réponse beta',
            'context' => [
                'model' => 'gemma2:2b',
                '__web_search' => [
                    'used' => true,
                ],
            ],
        ]);

        $component = Livewire::test(AIChatbot::class);

        $this->assertCount(2, $component->get('recentSessions'));
        $this->assertContains('session-alpha', array_column($component->get('recentSessions'), 'session_id'));
        $this->assertContains('session-beta', array_column($component->get('recentSessions'), 'session_id'));

        $component
            ->call('switchSession', 'session-beta')
            ->assertSet('sessionId', 'session-beta')
            ->assertSet('messages.0.content', 'Question beta')
            ->assertSet('messages.1.content', 'Réponse beta');
    }

    public function test_it_prepares_a_streaming_placeholder_with_the_current_search_mode(): void
    {
        config()->set('services.gemma.model', 'gemma2:2b');
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.web_search.url', 'http://searxng:8080');
        $this->bindChat(true, true);
        $this->bindWebSearch(true, true);

        $user = $this->createUser();
        $this->actingAs($user);

        session([
            'ai_chat_search_web' => true,
            'ai_chat_search_max_results' => 7,
        ]);

        Livewire::test(AIChatbot::class)
            ->set('message', 'Nouvelle question')
            ->call('send')
            ->assertSet('message', '')
            ->assertSet('isLoading', true)
            ->assertSet('searchMaxResults', 7)
            ->assertSet('messages.0.role', 'user')
            ->assertSet('messages.0.content', 'Nouvelle question')
            ->assertSet('messages.1.role', 'assistant')
            ->assertSet('messages.1.streaming', true)
            ->assertSet('messages.1.web_search_requested', true)
            ->assertSet('messages.1.sources_count', 0)
            ->assertDispatched('start-streaming');
    }


    public function test_it_renders_a_dedicated_preview_container_while_streaming(): void
    {
        config()->set('services.gemma.model', 'gemma2:2b');
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.web_search.url', 'http://searxng:8080');
        $this->bindChat(true, true);
        $this->bindWebSearch(true, true);

        $user = $this->createUser();
        $this->actingAs($user);

        Livewire::test(AIChatbot::class)
            ->set('messages', [
                ['role' => 'user', 'content' => 'Question', 'timestamp' => '14:00'],
                ['role' => 'assistant', 'content' => '', 'timestamp' => '14:00', 'streaming' => true, 'request_id' => 'stream-preview'],
            ])
            ->assertSeeHtml('data-chat-stream-preview="1"')
            ->assertSeeHtml('tt-markdown-hidden');
    }

    public function test_it_defaults_to_web_search_when_the_service_is_ready_and_no_preference_exists(): void
    {
        config()->set('services.gemma.model', 'gemma2:2b');
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.web_search.url', 'http://searxng:8080');
        $this->bindChat(true, true);
        $this->bindWebSearch(true, true);

        $user = $this->createUser();
        $this->actingAs($user);

        session()->forget('ai_chat_search_web');

        Livewire::test(AIChatbot::class)
            ->assertSet('webSearchAvailable', true)
            ->assertSet('useWebSearch', true);
    }

    public function test_it_attaches_stream_metadata_and_persists_sources_after_stream_completion(): void
    {
        config()->set('services.gemma.model', 'gemma2:2b');
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.web_search.url', 'http://searxng:8080');
        $this->bindChat(true, true);
        $this->bindWebSearch(true, true);

        $user = $this->createUser();
        $this->actingAs($user);

        StreamConversationMetadata::put($user->id, 'stream-42', [
            'sources' => [
                ['url' => 'https://docs.ollama.com', 'title' => 'Documentation Ollama'],
            ],
            'web_search_used' => true,
            'usage' => ['eval_count' => 12],
            'model' => 'gemma2:2b',
        ]);

        Livewire::test(AIChatbot::class)
            ->set('messages', [
                ['role' => 'user', 'content' => 'Question', 'timestamp' => '14:00'],
                ['role' => 'assistant', 'content' => '', 'timestamp' => '14:00', 'streaming' => true, 'request_id' => 'stream-42'],
            ])
            ->set('useWebSearch', true)
            ->call('finishStream', 'Question', 'Réponse enrichie', 'stream-42')
            ->assertSet('isLoading', false)
            ->assertSet('messages.1.content', 'Réponse enrichie')
            ->assertSet('messages.1.web_search_used', true)
            ->assertSet('messages.1.sources_count', 1);

        $this->assertDatabaseHas('ai_conversations', [
            'user_id' => $user->id,
            'message' => 'Question',
            'response' => 'Réponse enrichie',
        ]);
    }

    public function test_it_starts_a_new_conversation_without_deleting_previous_history(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        $this->bindChat(true, false);
        $this->bindWebSearch(false, false);

        $user = $this->createUser();
        $this->actingAs($user);

        session(['ai_chat_session' => 'session-previous']);

        AIConversation::create([
            'user_id' => $user->id,
            'session_id' => 'session-previous',
            'message' => 'Question à garder',
            'response' => 'Réponse à garder',
            'context' => ['model' => 'gemma2:2b'],
        ]);

        $component = Livewire::test(AIChatbot::class)
            ->call('startNewConversation')
            ->assertSet('messages', [])
            ->assertSet('isLoading', false);

        $this->assertDatabaseHas('ai_conversations', [
            'user_id' => $user->id,
            'session_id' => 'session-previous',
            'message' => 'Question à garder',
        ]);

        $this->assertNotSame('session-previous', $component->get('sessionId'));
        $this->assertCount(1, $component->get('recentSessions'));
    }

    public function test_it_clears_the_chat_and_rotates_the_session(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        $this->bindChat(true, false);
        $this->bindWebSearch(false, false);

        $user = $this->createUser();
        $this->actingAs($user);

        session(['ai_chat_session' => 'session-clear']);

        AIConversation::create([
            'user_id' => $user->id,
            'session_id' => 'session-clear',
            'message' => 'Question à effacer',
            'response' => 'Réponse à effacer',
            'context' => ['model' => 'gemma2:2b'],
        ]);

        $component = Livewire::test(AIChatbot::class)
            ->call('clearChat')
            ->assertSet('messages', [])
            ->assertSet('isLoading', false);

        $this->assertDatabaseMissing('ai_conversations', [
            'user_id' => $user->id,
            'session_id' => 'session-clear',
        ]);

        $this->assertNotSame('session-clear', $component->get('sessionId'));
    }

    private function bindChat(bool $enabled, bool $supportsWebSearch): void
    {
        $chat = $this->createMock(ChatGenerationServiceContract::class);
        $chat->method('isEnabled')->willReturn($enabled);
        $chat->method('supportsWebSearch')->willReturn($supportsWebSearch);

        $this->app->instance(ChatGenerationServiceContract::class, $chat);
    }

    private function bindWebSearch(bool $enabled, bool $ready): void
    {
        $webSearch = $this->createMock(WebSearchServiceContract::class);
        $webSearch->method('isEnabled')->willReturn($enabled);
        $webSearch->method('isReady')->willReturn($ready);

        $this->app->instance(WebSearchServiceContract::class, $webSearch);
    }
}
