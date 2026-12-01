<?php

namespace Tests\Unit\Services\AI;

use App\Models\AIAnalysis;
use App\Models\AIConversation;
use App\Models\Category;
use App\Models\Publication;
use App\Services\AI\AIAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AIAnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    protected function tearDown(): void
    {
        Cache::flush();

        parent::tearDown();
    }

    public function test_it_counts_distinct_sessions_and_returns_recent_analysis_summaries(): void
    {
        $user = $this->createUser();
        $category = Category::query()->create([
            'name' => 'IA',
            'slug' => 'ia-' . uniqid(),
        ]);
        $publication = Publication::query()->create([
            'title' => 'Publication IA',
            'slug' => 'publication-ia-' . uniqid(),
            'abstract' => 'Résumé',
            'content' => 'Contenu',
            'author_id' => $user->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ]);

        AIConversation::query()->create([
            'user_id' => $user->id,
            'session_id' => 'session-1',
            'message' => 'Bonjour',
            'response' => 'Salut',
        ]);
        AIConversation::query()->create([
            'user_id' => $user->id,
            'session_id' => 'session-1',
            'message' => 'Encore',
            'response' => 'Réponse',
        ]);
        AIConversation::query()->create([
            'user_id' => $user->id,
            'session_id' => 'session-2',
            'message' => 'Autre session',
            'response' => 'Réponse 2',
        ]);

        AIAnalysis::query()->create([
            'publication_id' => $publication->id,
            'user_id' => $user->id,
            'analysis_type' => 'summary',
            'summary' => 'Résumé IA',
            'confidence_score' => 0.95,
        ]);

        $data = (new AIAnalyticsService())->getAnalytics();

        $this->assertSame(1, $data['total_analyses']);
        $this->assertSame(2, $data['total_conversations']);
        $this->assertContains(['analysis_type' => 'summary', 'count' => 1], $data['analyses_by_type']);
        $this->assertSame('Résumé IA', $data['recent_analyses'][0]['summary']);
        $this->assertSame($user->id, $data['recent_analyses'][0]['user']['id']);
        $this->assertSame($publication->id, $data['recent_analyses'][0]['publication']['id']);
    }
}