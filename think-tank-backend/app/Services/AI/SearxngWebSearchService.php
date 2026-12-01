<?php

namespace App\Services\AI;

use App\Contracts\AI\WebSearchServiceContract;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SearxngWebSearchService implements WebSearchServiceContract
{
    private string $baseUrl;
    private int $timeout;
    private bool $enabled;
    private int $maxResults;
    private string $language;
    private string $categories;
    private int $safeSearch;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.web_search.url', ''), '/');
        $this->timeout = (int) config('services.web_search.timeout', 10);
        $this->enabled = (bool) config('services.web_search.enabled', false);
        $this->maxResults = (int) config('services.web_search.max_results', 5);
        $this->language = (string) config('services.web_search.language', 'fr');
        $this->categories = (string) config('services.web_search.categories', 'general');
        $this->safeSearch = (int) config('services.web_search.safe_search', 1);
    }

    public function isEnabled(): bool
    {
        return $this->enabled && $this->baseUrl !== '';
    }

    public function isReady(bool $refresh = false): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $cacheKey = 'searxng:ready:' . md5($this->baseUrl);

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addSeconds(30), function (): bool {
            try {
                $response = Http::acceptJson()
                    ->timeout(min(5, $this->timeout))
                    ->get("{$this->baseUrl}/search", [
                        'q' => 'healthcheck',
                        'format' => 'json',
                        'language' => $this->language,
                        'safesearch' => $this->safeSearch,
                    ]);

                return $response->successful() && is_array($response->json());
            } catch (\Throwable $exception) {
                Log::warning('SearXNG readiness check failed', [
                    'message' => $exception->getMessage(),
                ]);

                return false;
            }
        });
    }

    public function search(string $query, array $options = []): array
    {
        $query = trim($query);
        if (!$this->isEnabled() || $query === '') {
            return [];
        }

        $limit = max(1, min(10, (int) ($options['max_results'] ?? $this->maxResults)));
        $allowedDomains = $this->normalizeDomains($options['allowed_domains'] ?? []);

        $params = [
            'q' => $query,
            'format' => 'json',
            'language' => (string) ($options['language'] ?? $this->language),
            'safesearch' => (int) ($options['safe_search'] ?? $this->safeSearch),
        ];

        $categories = trim((string) ($options['categories'] ?? $this->categories));
        if ($categories !== '') {
            $params['categories'] = $categories;
        }

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->get("{$this->baseUrl}/search", $params);

            if (!$response->successful()) {
                Log::warning('SearXNG request failed', [
                    'status' => $response->status(),
                ]);

                return [];
            }

            return collect((array) $response->json('results', []))
                ->filter(fn ($result) => is_array($result) && !empty($result['url']))
                ->map(function (array $result) {
                    return array_filter([
                        'title' => isset($result['title']) ? trim((string) $result['title']) : null,
                        'url' => trim((string) $result['url']),
                        'snippet' => isset($result['content']) ? trim((string) $result['content']) : null,
                        'engine' => isset($result['engine']) ? trim((string) $result['engine']) : null,
                    ], fn ($value) => $value !== null && $value !== '');
                })
                ->filter(fn (array $result) => $result['url'] !== '' && $this->matchesAllowedDomains($result['url'], $allowedDomains))
                ->unique('url')
                ->take($limit)
                ->values()
                ->all();
        } catch (\Throwable $exception) {
            Log::error('SearXNG service failure', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    private function normalizeDomains(array $domains): array
    {
        return collect($domains)
            ->filter(fn ($domain) => is_string($domain) && trim($domain) !== '')
            ->map(fn (string $domain) => preg_replace('#^https?://#i', '', trim($domain)) ?? trim($domain))
            ->map(fn (string $domain) => rtrim($domain, '/'))
            ->filter(fn (string $domain) => $domain !== '' && !str_contains($domain, ' '))
            ->values()
            ->take(10)
            ->all();
    }

    private function matchesAllowedDomains(string $url, array $allowedDomains): bool
    {
        if ($allowedDomains === []) {
            return true;
        }

        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return false;
        }

        foreach ($allowedDomains as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return true;
            }
        }

        return false;
    }
}