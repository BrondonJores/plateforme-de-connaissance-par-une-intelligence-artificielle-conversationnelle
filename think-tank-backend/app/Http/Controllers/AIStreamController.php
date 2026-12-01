<?php

namespace App\Http\Controllers;

use App\Contracts\AI\StreamChatGenerationServiceContract;
use App\Http\Requests\AI\StreamChatRequest;
use App\Services\AI\AssistantRequestPlanner;
use App\Support\AI\StreamConversationMetadata;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AIStreamController extends Controller
{
    public function metadata(Request $request, string $requestId): JsonResponse
    {
        $userId = (int) ($request->user()?->id ?? 0);
        $metadata = StreamConversationMetadata::pull(
            $userId,
            $requestId,
            $this->guestAudienceScope($request),
        );

        return response()->json([
            'request_id' => $requestId,
            'model' => (string) ($metadata['model'] ?? config('services.gemma.model', 'gemma2:2b')),
            'web_search_used' => (bool) ($metadata['web_search_used'] ?? false),
            'usage' => is_array($metadata['usage'] ?? null) ? $metadata['usage'] : [],
            'sources' => array_values(array_filter(array_map(
                fn (mixed $source): array => $this->normalizeSource($source),
                is_array($metadata['sources'] ?? null) ? $metadata['sources'] : [],
            ))),
        ]);
    }

    public function stream(
        StreamChatRequest $request,
        StreamChatGenerationServiceContract $chat,
        AssistantRequestPlanner $planner,
    ): StreamedResponse|JsonResponse {
        if (!$chat->isEnabled()) {
            return response()->json([
                'message' => 'Le service de streaming IA est indisponible',
            ], 503);
        }

        if (!app()->runningUnitTests()) {
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
        }

        ini_set('output_buffering', '0');
        ini_set('zlib.output_compression', '0');

        $rawHistory = is_array($request->input('history', []))
            ? $request->input('history', [])
            : [];
        $assistantContext = is_array($request->input('assistant_context', []))
            ? $request->input('assistant_context', [])
            : [];
        $message = (string) $request->string('message');
        $messages = $this->buildMessages($rawHistory, $message);
        $webRequested = $request->boolean('search_web');
        $plan = $planner->plan(
            $message,
            $rawHistory,
            $assistantContext,
            $webRequested,
        );
        $searchMaxResults = $request->input(
            'search_max_results',
            $request->input('search_max_uses'),
        );
        $requestId = $request->input('request_id');
        $userId = (int) ($request->user()?->id ?? 0);
        $guestAudienceScope = $this->guestAudienceScope($request);

        return new StreamedResponse(function () use (
            $chat,
            $messages,
            $request,
            $plan,
            $searchMaxResults,
            $requestId,
            $userId,
            $guestAudienceScope,
        ) {
            $directReply = $plan['direct_reply'] ?? null;

            if (is_string($directReply) && trim($directReply) !== '') {
                echo $directReply;
                @flush();

                StreamConversationMetadata::put(
                    $userId,
                    is_string($requestId) ? $requestId : null,
                    [
                        'sources' => [],
                        'web_search_used' => false,
                        'usage' => [],
                        'model' => 'internal-public-data',
                    ],
                    600,
                    $guestAudienceScope,
                );

                return;
            }

            $result = $chat->streamChatResponse(
                $messages,
                function (string $chunk): void {
                    echo $chunk;
                    @flush();
                },
                (string) ($plan['system_prompt'] ?? ''),
                1024,
                [
                    'web_search' => [
                        'enabled' => (bool) ($plan['web_enabled'] ?? false),
                        'allowed_domains' => $request->input('search_domains', []),
                        'max_results' => $searchMaxResults,
                        'max_uses' => $searchMaxResults,
                        'verification_required' => (bool) ($plan['strict_external_verification'] ?? false),
                    ],
                ],
            );

            StreamConversationMetadata::put(
                $userId,
                is_string($requestId) ? $requestId : null,
                [
                    'sources' => array_values($result['sources'] ?? []),
                    'web_search_used' => (bool) ($result['web_search_used'] ?? false),
                    'usage' => is_array($result['usage'] ?? null)
                        ? $result['usage']
                        : [],
                    'model' => (string) config('services.gemma.model', 'gemma2:2b'),
                ],
                600,
                $guestAudienceScope,
            );
        }, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'no-cache, no-transform',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    private function buildMessages(array $history, string $userMessage): array
    {
        $messages = [];

        foreach ($history as $message) {
            if (!is_array($message)) {
                continue;
            }

            $role = $message['role'] ?? null;
            if (!in_array($role, ['user', 'assistant'], true)) {
                continue;
            }

            $content = $this->normalizeContent($message['content'] ?? '');
            if ($content === '') {
                continue;
            }

            $messages[] = [
                'role' => $role,
                'content' => $content,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => trim($userMessage),
        ];

        return $messages;
    }

    private function normalizeContent(mixed $content): string
    {
        if (is_string($content)) {
            return trim($content);
        }

        if (!is_array($content)) {
            return '';
        }

        $parts = [];
        foreach ($content as $block) {
            if (is_array($block) && isset($block['text']) && is_string($block['text'])) {
                $text = trim($block['text']);
                if ($text !== '') {
                    $parts[] = $text;
                }
            }
        }

        return trim(implode("\n", $parts));
    }

    private function normalizeSource(mixed $source): array
    {
        if (!is_array($source)) {
            return [];
        }

        $url = is_string($source['url'] ?? null)
            ? trim($source['url'])
            : '';
        $host = $url !== '' ? parse_url($url, PHP_URL_HOST) : null;

        return [
            'title' => is_string($source['title'] ?? null)
                ? trim($source['title'])
                : '',
            'url' => $url,
            'snippet' => is_string($source['snippet'] ?? null)
                ? trim($source['snippet'])
                : '',
            'domain' => is_string($source['domain'] ?? null)
                && trim($source['domain']) !== ''
                    ? trim($source['domain'])
                    : (is_string($host)
                        ? preg_replace('/^www\./', '', $host)
                        : ''),
        ];
    }

    private function guestAudienceScope(Request $request): ?string
    {
        if ($request->user() !== null) {
            return null;
        }

        $fingerprint = trim(($request->ip() ?? '') . '|' . (string) $request->userAgent());

        return $fingerprint !== '' ? hash('sha256', $fingerprint) : 'guest-anonymous';
    }
}
