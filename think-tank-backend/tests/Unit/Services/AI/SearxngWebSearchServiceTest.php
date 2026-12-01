<?php

namespace Tests\Unit\Services\AI;

use App\Services\AI\SearxngWebSearchService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SearxngWebSearchServiceTest extends TestCase
{
    public function test_it_reports_ready_when_the_json_search_endpoint_is_available(): void
    {
        Cache::flush();

        config()->set('services.web_search.enabled', true);
        config()->set('services.web_search.url', 'http://searxng:8080');
        config()->set('services.web_search.timeout', 10);
        config()->set('services.web_search.language', 'fr');
        config()->set('services.web_search.safe_search', 1);

        Http::fake([
            'http://searxng:8080/search*' => Http::response([
                'results' => [],
            ], 200),
        ]);

        $service = new SearxngWebSearchService();

        $this->assertTrue($service->isReady(true));
    }

    public function test_it_filters_results_by_allowed_domains(): void
    {
        config()->set('services.web_search.enabled', true);
        config()->set('services.web_search.url', 'http://searxng:8080');
        config()->set('services.web_search.timeout', 10);
        config()->set('services.web_search.max_results', 5);
        config()->set('services.web_search.language', 'fr');
        config()->set('services.web_search.categories', 'general');
        config()->set('services.web_search.safe_search', 1);

        Http::fake([
            'http://searxng:8080/search*' => Http::response([
                'results' => [
                    [
                        'title' => 'Documentation Ollama',
                        'url' => 'https://docs.ollama.com/reference',
                        'content' => 'Guide officiel Ollama',
                        'engine' => 'duckduckgo',
                    ],
                    [
                        'title' => 'Résultat externe',
                        'url' => 'https://example.org/article',
                        'content' => 'Autre résultat',
                        'engine' => 'duckduckgo',
                    ],
                ],
            ], 200),
        ]);

        $service = new SearxngWebSearchService();
        $results = $service->search('ollama', [
            'allowed_domains' => ['docs.ollama.com'],
            'max_results' => 3,
        ]);

        $this->assertCount(1, $results);
        $this->assertSame('https://docs.ollama.com/reference', $results[0]['url']);
        $this->assertSame('Documentation Ollama', $results[0]['title']);
    }
}