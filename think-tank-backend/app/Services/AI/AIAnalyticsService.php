<?php

namespace App\Services\AI;

use App\Contracts\AI\AIAnalyticsServiceContract;
use App\Models\AIAnalysis;
use App\Models\AIConversation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AIAnalyticsService implements AIAnalyticsServiceContract
{
    public function getAnalytics(): array
    {
        return Cache::remember('ai:analytics:v2', now()->addMinutes(5), function (): array {
            return [
                'total_analyses' => AIAnalysis::count(),
                'total_conversations' => AIConversation::query()->distinct()->count('session_id'),
                'analyses_by_type' => AIAnalysis::query()
                    ->select('analysis_type', DB::raw('count(*) as count'))
                    ->groupBy('analysis_type')
                    ->orderBy('analysis_type')
                    ->get()
                    ->map(fn (AIAnalysis $analysis): array => [
                        'analysis_type' => $analysis->analysis_type,
                        'count' => (int) $analysis->count,
                    ])
                    ->all(),
                'recent_analyses' => AIAnalysis::query()
                    ->with([
                        'user:id,username,first_name,last_name',
                        'publication:id,title,slug',
                    ])
                    ->latest()
                    ->limit(10)
                    ->get(['id', 'publication_id', 'user_id', 'analysis_type', 'summary', 'confidence_score', 'created_at'])
                    ->map(fn (AIAnalysis $analysis): array => [
                        'id' => $analysis->id,
                        'analysis_type' => $analysis->analysis_type,
                        'summary' => $analysis->summary,
                        'confidence_score' => $analysis->confidence_score,
                        'created_at' => $analysis->created_at->format('Y-m-d H:i:s'),
                        'user' => $analysis->user === null ? null : [
                            'id' => $analysis->user->id,
                            'username' => $analysis->user->username,
                            'first_name' => $analysis->user->first_name,
                            'last_name' => $analysis->user->last_name,
                        ],
                        'publication' => $analysis->publication === null ? null : [
                            'id' => $analysis->publication->id,
                            'title' => $analysis->publication->title,
                            'slug' => $analysis->publication->slug,
                        ],
                    ])
                    ->all(),
            ];
        });
    }
}