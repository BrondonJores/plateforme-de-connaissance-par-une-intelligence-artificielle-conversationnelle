<?php

namespace Tests\Unit\Services\AI;

use App\Contracts\TextGenerationService;
use App\Models\Category;
use App\Models\Publication;
use App\Models\User;
use App\Services\AI\AIResponseParser;
use App\Services\AI\PublicationSummaryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationSummaryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_the_existing_summary_without_calling_the_generator(): void
    {
        $publication = $this->makePublication([
            'ai_summary' => 'Résumé déjà présent',
            'ai_keywords' => ['alpha', 'beta'],
        ]);

        $generator = $this->createMock(TextGenerationService::class);
        $generator->expects($this->never())->method('generateText');

        $service = new PublicationSummaryService($generator, new AIResponseParser());

        $result = $service->generateFor($publication, 12);

        $this->assertSame('Résumé existant', $result['message']);
        $this->assertSame('Résumé déjà présent', $result['summary']);
        $this->assertSame(['alpha', 'beta'], $result['keywords']);
        $this->assertDatabaseCount('ai_analyses', 0);
    }

    public function test_it_generates_and_persists_the_summary_and_analysis(): void
    {
        $publication = $this->makePublication();
        $user = User::factory()->create();

        $generator = $this->createMock(TextGenerationService::class);
        $generator->expects($this->once())
            ->method('generateText')
            ->with($this->callback(function (array $messages) use ($publication): bool {
                return count($messages) === 1
                    && $messages[0]['role'] === 'user'
                    && str_contains($messages[0]['content'], $publication->title)
                    && str_contains($messages[0]['content'], $publication->content);
            }))
            ->willReturn("Résumé: Résumé généré\nMots-clés: alpha, beta, gamma");

        $service = new PublicationSummaryService($generator, new AIResponseParser());

        $result = $service->generateFor($publication, $user->id);

        $this->assertSame('Résumé généré', $result['message']);
        $this->assertSame('Résumé généré', $result['summary']);
        $this->assertSame(['alpha', 'beta', 'gamma'], $result['keywords']);

        $publication->refresh();

        $this->assertSame('Résumé généré', $publication->ai_summary);
        $this->assertSame(['alpha', 'beta', 'gamma'], $publication->ai_keywords);
        $this->assertDatabaseHas('ai_analyses', [
            'publication_id' => $publication->id,
            'user_id' => $user->id,
            'analysis_type' => 'summarization',
            'summary' => 'Résumé généré',
        ]);
    }

    private function makePublication(array $attributes = []): Publication
    {
        $author = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Recherche',
            'slug' => 'recherche-' . uniqid(),
        ]);

        return Publication::query()->create(array_merge([
            'title' => 'Publication IA',
            'slug' => 'publication-ia-' . uniqid(),
            'abstract' => 'Résumé de test',
            'content' => 'Contenu détaillé pour les tests unitaires.',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ], $attributes));
    }
}