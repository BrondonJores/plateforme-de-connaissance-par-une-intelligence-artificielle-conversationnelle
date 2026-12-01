<?php

namespace Tests\Unit\Services\AI;

use App\Contracts\TextGenerationService;
use App\Models\Category;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use App\Services\AI\ContentAssistantService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentAssistantServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_improves_text_and_removes_markdown_fences(): void
    {
        $generator = $this->createMock(TextGenerationService::class);
        $generator->method('isEnabled')->willReturn(true);
        $generator->expects($this->once())
            ->method('generateText')
            ->with(
                $this->callback(fn (array $messages): bool => str_contains($messages[0]['content'], 'Texte d\'origine')),
                'Tu es un assistant éditorial francophone précis et sobre.',
                1600,
            )
            ->willReturn("```markdown\nTexte amélioré\n```");

        $service = new ContentAssistantService($generator);

        $result = $service->improveText('<p>Texte initial</p>');

        $this->assertSame('Texte amélioré', $result);
    }

    public function test_it_uses_topic_context_for_summary_and_reply_suggestion(): void
    {
        $topic = $this->makeTopic();

        $generator = $this->createMock(TextGenerationService::class);
        $generator->method('isEnabled')->willReturn(true);
        $generator->expects($this->exactly(2))
            ->method('generateText')
            ->with(
                $this->callback(function (array $messages) use ($topic): bool {
                    return str_contains($messages[0]['content'], $topic->title)
                        && str_contains($messages[0]['content'], 'Premier message utile')
                        && str_contains($messages[0]['content'], 'Deuxième message utile');
                }),
                $this->isType('string'),
                $this->greaterThan(0),
            )
            ->willReturnOnConsecutiveCalls('Résumé forum', 'Réponse suggérée');

        $service = new ContentAssistantService($generator);

        $this->assertSame('Résumé forum', $service->summarizeForumTopic($topic));
        $this->assertSame('Réponse suggérée', $service->suggestForumReply($topic));
    }

    public function test_it_parses_recommended_ids_and_filters_invalid_values(): void
    {
        $publication = $this->makePublication([
            'title' => 'IA pour la santé',
            'abstract' => 'Un article sur la santé numérique.',
        ], ['IA', 'Santé']);

        $candidates = [
            ['id' => 11, 'title' => 'Analyse clinique par IA', 'abstract' => 'Médecine assistée.', 'category' => 'Recherche', 'tags' => ['IA']],
            ['id' => 12, 'title' => 'Systèmes d’aide médicale', 'abstract' => 'Santé connectée.', 'category' => 'Recherche', 'tags' => ['Santé']],
        ];

        $generator = $this->createMock(TextGenerationService::class);
        $generator->method('isEnabled')->willReturn(true);
        $generator->expects($this->once())
            ->method('generateText')
            ->willReturn('[999, 12, 11, 12]');

        $service = new ContentAssistantService($generator);

        $result = $service->recommendPublicationIds($publication, $candidates, 5);

        $this->assertSame([12, 11], $result);
    }

    public function test_it_falls_back_to_term_overlap_when_the_model_response_is_invalid(): void
    {
        $publication = $this->makePublication([
            'title' => 'Blockchain et traçabilité logistique',
            'abstract' => 'Étude sur la supply chain.',
        ], ['Blockchain', 'Logistique']);

        $candidates = [
            ['id' => 21, 'title' => 'Traçabilité blockchain de la supply chain', 'abstract' => 'Cas d’usage logistiques.', 'category' => 'Recherche', 'tags' => ['Blockchain', 'Supply chain']],
            ['id' => 22, 'title' => 'Jardinage urbain', 'abstract' => 'Culture de balcon.', 'category' => 'Loisirs', 'tags' => ['Nature']],
        ];

        $generator = $this->createMock(TextGenerationService::class);
        $generator->method('isEnabled')->willReturn(true);
        $generator->expects($this->once())
            ->method('generateText')
            ->willReturn('réponse inutilisable');

        $service = new ContentAssistantService($generator);

        $result = $service->recommendPublicationIds($publication, $candidates, 5);

        $this->assertSame([21], $result);
    }

    private function makeTopic(): ForumTopic
    {
        $creator = User::factory()->create();
        $participant = User::factory()->create();

        $topic = ForumTopic::query()->create([
            'title' => 'Optimiser la revue de littérature',
            'description' => 'Échange sur les bonnes pratiques de veille scientifique.',
            'created_by' => $creator->id,
        ]);

        ForumReply::query()->create([
            'topic_id' => $topic->id,
            'user_id' => $creator->id,
            'content' => 'Premier message utile',
        ]);

        ForumReply::query()->create([
            'topic_id' => $topic->id,
            'user_id' => $participant->id,
            'content' => 'Deuxième message utile',
        ]);

        return $topic->fresh();
    }

    private function makePublication(array $attributes = [], array $tags = []): Publication
    {
        $author = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Recherche',
            'slug' => 'recherche-' . uniqid(),
        ]);

        $publication = Publication::query()->create(array_merge([
            'title' => 'Publication de test',
            'slug' => 'publication-test-' . uniqid(),
            'abstract' => 'Résumé de test',
            'content' => 'Contenu détaillé pour les tests.',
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
