<?php

namespace App\Http\Controllers\API;

use App\Contracts\AI\AIAnalyticsServiceContract as AIAnalyticsService;
use App\Contracts\AI\AIConversationServiceContract as AIConversationService;
use App\Contracts\AI\ChatGenerationServiceContract as ChatGenerationService;
use App\Contracts\AI\PublicationSummaryServiceContract as PublicationSummaryService;
use App\Contracts\AI\WebSearchServiceContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\AI\ChatRequest;
use App\Http\Requests\AI\GenerateSummaryRequest;
use App\Models\Publication;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AIController extends Controller
{
    use AuthorizesRequests;

    public function generateSummary(GenerateSummaryRequest $request, PublicationSummaryService $summaries): JsonResponse
    {
        $publication = Publication::query()->findOrFail($request->integer('publication_id'));
        $this->authorize('view', $publication);

        try {
            return response()->json(
                $summaries->generateFor($publication, (int) $request->user()->id),
            );
        } catch (RuntimeException $exception) {
            return $this->aiUnavailableResponse('AI summary generation failed', [
                'publication_id' => $publication->id,
                'user_id' => $request->user()->id,
            ]);
        }
    }

    public function chat(ChatRequest $request, AIConversationService $conversations): JsonResponse
    {
        $validated = $request->validated();
        $sessionId = $validated['session_id'] ?? null;
        $searchMaxResults = $validated['search_max_results'] ?? ($validated['search_max_uses'] ?? null);

        try {
            return response()->json(
                $conversations->sendMessage(
                    (int) $request->user()->id,
                    (string) $request->string('message'),
                    $sessionId,
                    is_array($validated['context'] ?? null) ? $validated['context'] : [],
                    [
                        'web_search' => [
                            'enabled' => $request->boolean('search_web'),
                            'allowed_domains' => is_array($validated['search_domains'] ?? null) ? $validated['search_domains'] : [],
                            'max_results' => $searchMaxResults,
                            'max_uses' => $searchMaxResults,
                        ],
                    ],
                ),
            );
        } catch (RuntimeException $exception) {
            return $this->aiUnavailableResponse('AI chat request failed', [
                'user_id' => $request->user()->id,
                'session_id' => $sessionId,
            ]);
        }
    }

    public function getConversation(Request $request, string $sessionId, AIConversationService $conversations): JsonResponse
    {
        return response()->json([
            'conversations' => $conversations->conversationHistory((int) $request->user()->id, $sessionId),
        ]);
    }

    public function capabilities(ChatGenerationService $chat, WebSearchServiceContract $webSearch): JsonResponse
    {
        $this->authorize('use ai assistant');

        $webSearchConfigured = $chat->isEnabled()
            && (bool) config('services.haystack.enabled', false)
            && $webSearch->isEnabled();
        $webSearchReady = $chat->supportsWebSearch();

        return response()->json([
            'chat' => [
                'available' => $chat->isEnabled(),
                'model' => (string) config('services.gemma.model', 'gemma2:2b'),
            ],
            'web_search' => [
                'provider' => 'haystack+searxng',
                'configured' => $webSearchConfigured,
                'ready' => $webSearchReady,
                'available' => $webSearchReady,
            ],
        ]);
    }

    public function analytics(AIAnalyticsService $analytics): JsonResponse
    {
        $this->authorize('view ai analytics');

        return response()->json($analytics->getAnalytics());
    }

    private function aiUnavailableResponse(string $logMessage, array $context): JsonResponse
    {
        Log::warning($logMessage, $context);

        return response()->json([
            'message' => 'Le service IA est indisponible pour le moment',
        ], 503);
    }
}
