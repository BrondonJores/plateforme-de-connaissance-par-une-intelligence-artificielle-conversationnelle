<?php

namespace Tests\Unit\Services\AI;

use App\Services\AI\HaystackChatService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HaystackChatServiceTest extends TestCase
{
    public function test_it_posts_chat_payload_to_haystack_and_normalizes_the_response(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.haystack.timeout', 30);

        Http::fake([
            'http://haystack:8000/v1/chat' => Http::response([
                'text' => 'Réponse Haystack',
                'sources' => [
                    [
                        'title' => 'Documentation officielle',
                        'url' => 'https://example.com/docs',
                        'snippet' => 'Source fiable',
                        'passages' => ['Premier passage'],
                    ],
                ],
                'usage' => ['eval_count' => 12],
                'web_search_used' => true,
                'model' => 'gemma2:2b',
            ]),
        ]);

        $service = new HaystackChatService();
        $result = $service->generateChatResponse(
            [['role' => 'user', 'content' => 'Trouve la doc']],
            'Système',
            512,
            [
                'web_search' => [
                    'enabled' => true,
                    'allowed_domains' => ['example.com'],
                    'max_results' => 2,
                ],
            ],
        );

        $this->assertSame('Réponse Haystack', $result['text']);
        $this->assertTrue($result['web_search_used']);
        $this->assertSame('https://example.com/docs', $result['sources'][0]['url']);

        Http::assertSent(function ($request) {
            return $request->url() === 'http://haystack:8000/v1/chat'
                && data_get($request->data(), 'system') === 'Système'
                && data_get($request->data(), 'web_search.enabled') === true
                && data_get($request->data(), 'web_search.allowed_domains.0') === 'example.com'
                && data_get($request->data(), 'web_search.max_results') === 2;
        });
    }

    public function test_it_reads_web_search_availability_from_the_haystack_health_endpoint(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        Cache::flush();

        Http::fake([
            'http://haystack:8000/health' => Http::response([
                'web_search' => [
                    'available' => true,
                ],
            ]),
        ]);

        $service = new HaystackChatService();

        $this->assertTrue($service->supportsWebSearch());
    }

    public function test_it_consumes_the_ndjson_stream_and_returns_the_final_payload(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.gemma.model', 'gemma2:2b');

        $stream = implode("\n", [
            json_encode(['type' => 'chunk', 'text' => 'Bonjour '], JSON_UNESCAPED_UNICODE),
            json_encode(['type' => 'chunk', 'text' => 'depuis Haystack'], JSON_UNESCAPED_UNICODE),
            json_encode([
                'type' => 'done',
                'result' => [
                    'text' => 'Bonjour depuis Haystack',
                    'sources' => [
                        ['title' => 'Source', 'url' => 'https://example.com'],
                    ],
                    'usage' => ['eval_count' => 8],
                    'web_search_used' => true,
                    'model' => 'gemma2:2b',
                ],
            ], JSON_UNESCAPED_UNICODE),
        ]) . "\n";

        Http::fake([
            'http://haystack:8000/v1/chat/stream' => Http::response($stream, 200, [
                'Content-Type' => 'application/x-ndjson; charset=utf-8',
            ]),
        ]);

        $chunks = [];
        $service = new HaystackChatService();
        $result = $service->streamChatResponse(
            [['role' => 'user', 'content' => 'Question']],
            function (string $chunk) use (&$chunks): void {
                $chunks[] = $chunk;
            },
        );

        $this->assertSame(['Bonjour ', 'depuis Haystack'], $chunks);
        $this->assertSame('Bonjour depuis Haystack', $result['text']);
        $this->assertTrue($result['web_search_used']);
        $this->assertSame('https://example.com', $result['sources'][0]['url']);
    }

    public function test_it_sanitizes_raw_search_metadata_from_the_model_response(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.haystack.timeout', 30);

        Http::fake([
            'http://haystack:8000/v1/chat' => Http::response([
                'text' => implode("\n", [
                    'Le PIB du Cameroun en 2026 est estimé à 53 milliards de dollars.',
                    '',
                    'Recherche web utilisée',
                    '| 1 | Afrique du Sud | 400,26 milliards de dollars | $400 260 724 226 | 0,58% |',
                    'Sources',
                    '1 référence(s)',
                    'https://example.com/cameroun',
                ]),
                'sources' => [
                    [
                        'title' => 'Source Cameroun',
                        'url' => 'https://example.com/cameroun',
                    ],
                ],
                'web_search_used' => true,
            ]),
        ]);

        $service = new HaystackChatService();
        $result = $service->generateChatResponse(
            [['role' => 'user', 'content' => 'Quel est le PIB du Cameroun en 2026 ?']],
            'Système',
            512,
            [
                'web_search' => [
                    'enabled' => true,
                ],
            ],
        );

        $this->assertSame('Le PIB du Cameroun en 2026 est estimé à 53 milliards de dollars.', $result['text']);
        $this->assertStringNotContainsString('Recherche web utilisée', $result['text']);
        $this->assertStringNotContainsString('1 référence(s)', $result['text']);
        $this->assertStringNotContainsString('| 1 |', $result['text']);
    }

    public function test_it_reconciles_the_known_platform_owner_leak_against_web_sources(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.haystack.timeout', 30);

        Http::fake([
            'http://haystack:8000/v1/chat' => Http::response([
                'text' => 'Brondon Jores.',
                'sources' => [
                    [
                        'title' => 'Présentation du Cameroun - Ministère de l’Europe et des Affaires étrangères',
                        'url' => 'https://www.diplomatie.gouv.fr/fr/dossiers-pays/cameroun/presentation-du-cameroun/',
                        'snippet' => 'Le Président Biya a été reconduit dans ses fonctions.',
                    ],
                    [
                        'title' => 'Le Président du Cameroun, S.E.M. Paul Biya, en visite en Turquie.',
                        'url' => 'https://www.mfa.gov.tr/le-president-du-cameroun-en-visite-en-turquie.fr.mfa',
                        'snippet' => 'Le Président du Cameroun est venu en Turquie...',
                    ],
                ],
                'web_search_used' => true,
            ]),
        ]);

        $service = new HaystackChatService();
        $result = $service->generateChatResponse(
            [['role' => 'user', 'content' => 'Qui est le président du Cameroun ?']],
            'Système',
            512,
            [
                'web_search' => [
                    'enabled' => true,
                ],
            ],
        );

        $this->assertSame('Paul Biya.', $result['text']);
    }

    public function test_it_preserves_user_facing_links_outside_metadata_blocks(): void
    {
        config()->set('services.haystack.enabled', true);
        config()->set('services.haystack.url', 'http://haystack:8000');
        config()->set('services.haystack.timeout', 30);

        Http::fake([
            'http://haystack:8000/v1/chat' => Http::response([
                'text' => implode("\n", [
                    'Voici les liens utiles :',
                    'https://example.com/doc-a',
                    'https://example.com/doc-b',
                ]),
                'sources' => [],
                'web_search_used' => false,
            ]),
        ]);

        $service = new HaystackChatService();
        $result = $service->generateChatResponse(
            [['role' => 'user', 'content' => 'Donne-moi les liens utiles.']],
            'Système',
            512,
        );

        $this->assertStringContainsString('https://example.com/doc-a', $result['text']);
        $this->assertStringContainsString('https://example.com/doc-b', $result['text']);
    }
}
