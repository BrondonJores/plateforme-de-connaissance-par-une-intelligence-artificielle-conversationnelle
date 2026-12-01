<?php

namespace App\Services\AI;

use App\Contracts\AI\ChatGenerationServiceContract;
use App\Contracts\AI\StreamChatGenerationServiceContract;
use App\Contracts\TextGenerationService;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class HaystackChatService implements TextGenerationService, ChatGenerationServiceContract, StreamChatGenerationServiceContract
{
    private string $baseUrl;
    private int $timeout;
    private bool $enabled;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.haystack.url', ''), '/');
        $this->timeout = (int) config('services.haystack.timeout', 180);
        $this->enabled = (bool) config('services.haystack.enabled', false);
    }

    public function isEnabled(): bool
    {
        return $this->enabled && $this->baseUrl !== '';
    }

    public function supportsWebSearch(): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        return (bool) data_get($this->health(), 'web_search.available', false);
    }

    public function generateText(array $messages, ?string $system = null, int $maxTokens = 1024): string
    {
        return $this->generateChatResponse($messages, $system, $maxTokens)['text'];
    }

    public function generateChatResponse(array $messages, ?string $system = null, int $maxTokens = 1024, array $options = []): array
    {
        if (!$this->isEnabled()) {
            throw new RuntimeException('Haystack est désactivé.');
        }

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->post("{$this->baseUrl}/v1/chat", $this->buildPayload($messages, $system, $maxTokens, $options));

            if (!$response->successful()) {
                Log::warning('Haystack chat request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new RuntimeException('La génération Haystack a échoué.');
            }

            return $this->normalizeResponse((array) $response->json());
        } catch (\Throwable $exception) {
            Log::error('Haystack chat service failure', [
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('Le service Haystack est indisponible.', 0, $exception);
        }
    }

    public function streamChatResponse(
        array $messages,
        callable $onChunk,
        ?string $system = null,
        int $maxTokens = 1024,
        array $options = [],
    ): array {
        if (!$this->isEnabled()) {
            throw new RuntimeException('Haystack est désactivé.');
        }

        try {
            $response = Http::acceptJson()
                ->timeout($this->timeout)
                ->withOptions(['stream' => true])
                ->post("{$this->baseUrl}/v1/chat/stream", $this->buildPayload($messages, $system, $maxTokens, $options));

            if (!$response->successful()) {
                Log::warning('Haystack stream request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                throw new RuntimeException('Le streaming Haystack a échoué.');
            }

            return $this->consumeStream($response, $onChunk);
        } catch (\Throwable $exception) {
            Log::error('Haystack stream service failure', [
                'message' => $exception->getMessage(),
            ]);

            throw new RuntimeException('Le service Haystack est indisponible.', 0, $exception);
        }
    }

    private function health(bool $refresh = false): array
    {
        $cacheKey = 'haystack:health:' . md5($this->baseUrl);

        if ($refresh) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, now()->addSeconds(30), function (): array {
            try {
                $response = Http::acceptJson()
                    ->timeout(min(10, $this->timeout))
                    ->get("{$this->baseUrl}/health");

                if (!$response->successful()) {
                    return [];
                }

                return (array) $response->json();
            } catch (\Throwable $exception) {
                Log::warning('Haystack health check failed', [
                    'message' => $exception->getMessage(),
                ]);

                return [];
            }
        });
    }

    private function buildPayload(array $messages, ?string $system, int $maxTokens, array $options): array
    {
        return [
            'messages' => $messages,
            'system' => $system,
            'max_tokens' => $maxTokens,
            'web_search' => [
                'enabled' => (bool) data_get($options, 'web_search.enabled', false),
                'allowed_domains' => array_values((array) data_get($options, 'web_search.allowed_domains', [])),
                'max_results' => max(1, min(10, (int) data_get($options, 'web_search.max_results', data_get($options, 'web_search.max_uses', 5)))),
                'verification_required' => (bool) data_get($options, 'web_search.verification_required', false),
            ],
        ];
    }

    private function normalizeResponse(array $payload): array
    {
        $sources = collect((array) ($payload['sources'] ?? []))
            ->filter(fn ($source) => is_array($source) && !empty($source['url']))
            ->map(fn (array $source) => array_filter([
                'title' => isset($source['title']) ? trim((string) $source['title']) : null,
                'url' => trim((string) $source['url']),
                'snippet' => isset($source['snippet']) ? trim((string) $source['snippet']) : null,
                'engine' => isset($source['engine']) ? trim((string) $source['engine']) : null,
                'passages' => isset($source['passages']) && is_array($source['passages']) ? array_values($source['passages']) : null,
            ], fn ($value) => $value !== null && $value !== ''))
            ->values()
            ->all();

        $text = $this->sanitizeAssistantText((string) ($payload['text'] ?? ''));
        $text = $this->reconcileAnswerAgainstSources(
            $text,
            $sources,
            (bool) ($payload['web_search_used'] ?? false),
        );

        if ($text === '') {
            throw new RuntimeException('Haystack a retourné une réponse vide.');
        }

        return [
            'text' => $text,
            'assistant_content' => [
                ['type' => 'text', 'text' => $text],
            ],
            'sources' => $sources,
            'usage' => is_array($payload['usage'] ?? null) ? $payload['usage'] : [],
            'web_search_used' => (bool) ($payload['web_search_used'] ?? false),
            'model' => $this->assistantLabel(),
        ];
    }

    private function sanitizeAssistantText(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($text === '') {
            return '';
        }

        $lines = preg_split('/\n/', $text) ?: [];
        $cleaned = [];
        $droppingMetadataBlock = false;

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                if (!$droppingMetadataBlock && ($cleaned === [] || end($cleaned) !== '')) {
                    $cleaned[] = '';
                }

                continue;
            }

            if ($this->isMetadataHeaderLine($line)) {
                $droppingMetadataBlock = true;
                continue;
            }

            if ($droppingMetadataBlock) {
                if ($this->isLikelyMetadataLine($line)) {
                    continue;
                }

                $droppingMetadataBlock = false;
            }

            $cleaned[] = $line;
        }

        $cleanedText = trim(implode("\n", $cleaned));
        $cleanedText = preg_replace("/\n{3,}/", "\n\n", $cleanedText) ?? $cleanedText;

        return trim((string) $cleanedText);
    }

    private function reconcileAnswerAgainstSources(string $text, array $sources, bool $webSearchUsed): string
    {
        $normalizedText = mb_strtolower(trim($text));

        if (!$webSearchUsed || $normalizedText === '' || $sources === []) {
            return $text;
        }

        $answerCandidates = $this->namedCandidates($text);
        if ($answerCandidates === []) {
            return $text;
        }

        $sourceCorpus = mb_strtolower($this->sourceCorpus($sources));
        if ($sourceCorpus === '') {
            return $text;
        }

        $missingAnswerCandidates = array_values(array_filter(
            $answerCandidates,
            fn (string $candidate): bool => !str_contains($sourceCorpus, mb_strtolower($candidate)),
        ));

        if ($missingAnswerCandidates === []) {
            return $text;
        }

        $dominantSourceCandidates = collect($this->namedCandidatesWithCounts($this->sourceCorpus($sources)))
            ->filter(fn (int $count, string $candidate): bool => $count >= 2)
            ->sortByDesc(fn (int $count): int => $count)
            ->keys()
            ->values()
            ->all();

        if (count($dominantSourceCandidates) === 1 && mb_strlen(trim($text)) <= 80) {
            return $dominantSourceCandidates[0] . '.';
        }

        return 'Je ne peux pas confirmer cette réponse telle quelle à partir des sources web récupérées.';
    }

    private function sourceCorpus(array $sources): string
    {
        return collect($sources)
            ->flatMap(function (array $source): array {
                $parts = [];

                foreach (['title', 'snippet'] as $field) {
                    if (is_string($source[$field] ?? null) && trim((string) $source[$field]) !== '') {
                        $parts[] = trim((string) $source[$field]);
                    }
                }

                foreach ((array) ($source['passages'] ?? []) as $passage) {
                    if (is_string($passage) && trim($passage) !== '') {
                        $parts[] = trim($passage);
                    }
                }

                return $parts;
            })
            ->implode("\n");
    }

    private function namedCandidates(string $text): array
    {
        return array_keys($this->namedCandidatesWithCounts($text));
    }

    private function namedCandidatesWithCounts(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        preg_match_all(
            '/\b[\p{Lu}][\p{L}\'\-’]+(?:\s+[\p{Lu}][\p{L}\'\-’]+){1,3}\b/u',
            $text,
            $matches,
        );

        $counts = [];

        foreach ($matches[0] ?? [] as $candidate) {
            $normalized = trim((string) preg_replace('/\s+/', ' ', $candidate));
            if ($normalized === '' || $this->isWeakNamedCandidate($normalized)) {
                continue;
            }

            $counts[$normalized] = ($counts[$normalized] ?? 0) + 1;
        }

        arsort($counts);

        return $counts;
    }

    private function isWeakNamedCandidate(string $candidate): bool
    {
        $normalized = mb_strtolower($candidate);

        return str_starts_with($normalized, 'le ')
            || str_starts_with($normalized, 'la ')
            || str_starts_with($normalized, 'les ')
            || str_starts_with($normalized, 'un ')
            || str_starts_with($normalized, 'une ')
            || str_starts_with($normalized, 'des ')
            || str_starts_with($normalized, 'du ')
            || str_starts_with($normalized, 'de ')
            || str_starts_with($normalized, 'président ')
            || str_starts_with($normalized, 'president ')
            || str_contains($normalized, 'ministère')
            || str_contains($normalized, 'ministere')
            || str_contains($normalized, 'république')
            || str_contains($normalized, 'republique');
    }

    private function isMetadataHeaderLine(string $line): bool
    {
        $normalized = mb_strtolower(trim($line));

        return in_array($normalized, [
            'recherche web utilisée',
            'sources',
            'source',
        ], true);
    }

    private function isLikelyMetadataLine(string $line): bool
    {
        $normalized = mb_strtolower(trim($line));

        if ($normalized === '') {
            return true;
        }

        if (preg_match('/^\d+\s+référence\(s\)$/u', $normalized) === 1) {
            return true;
        }

        if (preg_match('/^\d+\s+source\(s\)$/u', $normalized) === 1) {
            return true;
        }

        if (preg_match('/^https?:\/\/\S+$/iu', $line) === 1) {
            return true;
        }

        if (preg_match('/^\|.+\|$/u', $line) === 1) {
            return true;
        }

        if (substr_count($line, '|') >= 4) {
            return true;
        }

        if (preg_match('/^\d+\s*\|\s*/u', $line) === 1) {
            return true;
        }

        if (preg_match('/^[-*]?\s*(source|sources|référence|références)\s*:?\s*$/u', $normalized) === 1) {
            return true;
        }

        return false;
    }

    private function consumeStream(Response $response, callable $onChunk): array
    {
        $body = $response->toPsrResponse()->getBody();
        $buffer = '';
        $text = '';
        $result = null;

        while (!$body->eof()) {
            $chunk = $body->read(8192);
            if ($chunk === '') {
                continue;
            }

            $buffer .= $chunk;

            while (($newlinePosition = strpos($buffer, "\n")) !== false) {
                $line = substr($buffer, 0, $newlinePosition);
                $buffer = substr($buffer, $newlinePosition + 1);
                $this->consumeStreamLine($line, $onChunk, $text, $result);
            }
        }

        if ($buffer !== '') {
            $this->consumeStreamLine($buffer, $onChunk, $text, $result);
        }

        if (is_array($result)) {
            $normalized = $this->normalizeResponse($result);
            if ($normalized['text'] === '' && $text !== '') {
                $normalized['text'] = trim($text);
                $normalized['assistant_content'] = [
                    ['type' => 'text', 'text' => trim($text)],
                ];
            }

            return $normalized;
        }

        if (trim($text) === '') {
            throw new RuntimeException('Haystack a retourné un stream vide.');
        }

        return [
            'text' => trim($text),
            'assistant_content' => [
                ['type' => 'text', 'text' => trim($text)],
            ],
            'sources' => [],
            'usage' => [],
            'web_search_used' => false,
            'model' => $this->assistantLabel(),
        ];
    }

    private function assistantLabel(): string
    {
        return (string) config('services.assistant.name', 'Nora');
    }

    private function consumeStreamLine(string $line, callable $onChunk, string &$text, mixed &$result): void
    {
        $line = trim($line);
        if ($line === '') {
            return;
        }

        $payload = json_decode($line, true);
        if (!is_array($payload)) {
            return;
        }

        $type = $payload['type'] ?? null;
        if ($type === 'chunk') {
            $chunk = isset($payload['text']) ? (string) $payload['text'] : '';
            if ($chunk !== '') {
                $text .= $chunk;
                $onChunk($chunk);
            }

            return;
        }

        if ($type === 'done' && is_array($payload['result'] ?? null)) {
            $result = $payload['result'];

            return;
        }

        if ($type === 'error') {
            throw new RuntimeException(isset($payload['message']) ? (string) $payload['message'] : 'Le stream Haystack a échoué.');
        }
    }
}
