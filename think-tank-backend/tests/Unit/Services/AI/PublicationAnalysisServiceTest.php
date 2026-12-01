<?php

namespace Tests\Unit\Services\AI;

use App\Contracts\TextGenerationService;
use App\Models\Category;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use App\Services\AI\AIResponseParser;
use App\Services\AI\PublicationAnalysisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicationAnalysisServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_generates_and_persists_a_full_publication_analysis(): void
    {
        $publication = $this->makePublication();
        $user = User::factory()->create();

        $generator = $this->createMock(TextGenerationService::class);
        $generator->method('isEnabled')->willReturn(true);
        $generator->expects($this->once())
            ->method('generateText')
            ->with(
                $this->callback(function (array $messages) use ($publication): bool {
                    return str_contains($messages[0]['content'], $publication->title)
                        && str_contains($messages[0]['content'], $publication->content);
                }),
                'Tu analyses des publications et tu réponds uniquement avec les éléments demandés.',
                1600,
            )
            ->willReturn(json_encode([
                'summary' => 'Résumé généré par l’IA.',
                'keywords' => ['alpha', 'beta', 'gamma'],
                'sentiment' => 'positif',
                'confidence' => 88,
                'suggested_tags' => ['IA', 'Santé'],
            ], JSON_UNESCAPED_UNICODE));

        $service = new PublicationAnalysisService($generator, new AIResponseParser());

        $result = $service->analyze($publication, $user->id);

        $this->assertSame('Résumé généré par l’IA.', $result['summary']);
        $this->assertSame(['alpha', 'beta', 'gamma'], $result['keywords']);
        $this->assertSame('positif', $result['sentiment']);
        $this->assertSame(88.0, $result['confidence']);
        $this->assertSame(['IA', 'Santé'], $result['suggested_tags']);

        $publication->refresh()->load('tags');

        $this->assertSame('Résumé généré par l’IA.', $publication->ai_summary);
        $this->assertSame(['alpha', 'beta', 'gamma'], $publication->ai_keywords);
        $this->assertCount(3, $publication->aiAnalyses);
        $this->assertSame(['IA', 'Santé'], $publication->tags->pluck('name')->sort()->values()->all());
    }

    public function test_it_falls_back_to_text_parsing_when_the_model_does_not_return_valid_json(): void
    {
        $publication = $this->makePublication();
        $user = User::factory()->create();

        $generator = $this->createMock(TextGenerationService::class);
        $generator->method('isEnabled')->willReturn(true);
        $generator->expects($this->once())
            ->method('generateText')
            ->willReturn(implode("\n", [
                'Résumé: Résumé alternatif',
                'Mots-clés: alpha, beta',
                'Sentiment: neutre',
                'Confiance: 62',
                'Tags suggérés: gamma, delta',
            ]));

        $service = new PublicationAnalysisService($generator, new AIResponseParser());

        $result = $service->analyze($publication, $user->id);

        $this->assertSame('Résumé alternatif', $result['summary']);
        $this->assertSame(['alpha', 'beta'], $result['keywords']);
        $this->assertSame('neutre', $result['sentiment']);
        $this->assertSame(62.0, $result['confidence']);
        $this->assertSame(['gamma', 'delta'], $result['suggested_tags']);
    }

    public function test_it_does_not_attach_suggested_tags_when_the_publication_already_has_tags(): void
    {
        $publication = $this->makePublication(['abstract' => 'Sujet existant'], ['Existant']);
        $user = User::factory()->create();

        $generator = $this->createMock(TextGenerationService::class);
        $generator->method('isEnabled')->willReturn(true);
        $generator->expects($this->once())
            ->method('generateText')
            ->willReturn(json_encode([
                'summary' => 'Résumé stable.',
                'keywords' => ['alpha'],
                'sentiment' => 'neutre',
                'confidence' => 70,
                'suggested_tags' => ['Nouveau tag'],
            ], JSON_UNESCAPED_UNICODE));

        $service = new PublicationAnalysisService($generator, new AIResponseParser());

        $service->analyze($publication, $user->id);

        $publication->refresh()->load('tags');

        $this->assertSame(['Existant'], $publication->tags->pluck('name')->all());
    }

    private function makePublication(array $attributes = [], array $tags = []): Publication
    {
        $author = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Recherche',
            'slug' => 'recherche-' . uniqid(),
        ]);

        $publication = Publication::query()->create(array_merge([
            'title' => 'Publication analytique',
            'slug' => 'publication-analytique-' . uniqid(),
            'abstract' => 'Résumé de test',
            'content' => 'Contenu scientifique détaillé pour les tests unitaires.',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ], $attributes));

        foreach ($tags as $tagName) {
            $tag = Tag::query()->create(['name' => $tagName]);
            $publication->tags()->attach($tag->id);
        }

        return $publication->fresh(['tags', 'category']);
    }
}
