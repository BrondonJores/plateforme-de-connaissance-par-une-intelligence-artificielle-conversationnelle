<?php

namespace Tests\Unit\Services\AI;

use App\Contracts\AI\ChatGenerationServiceContract;
use App\Contracts\Events\EventQueryServiceContract;
use App\Contracts\Publications\PublicationQueryServiceContract;
use App\Contracts\Users\UserDirectoryServiceContract;
use App\Models\Category;
use App\Models\Publication;
use App\Models\Role;
use App\Models\User;
use App\Services\AI\AssistantKnowledgeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssistantKnowledgeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_a_publication_orientation_context_for_broad_guidance_requests(): void
    {
        $author = User::factory()->create([
            'first_name' => 'Sarah',
            'last_name' => 'Mansouri',
        ]);

        $economy = Category::create([
            'name' => 'Économie',
            'slug' => 'economie',
            'description' => 'Articles et recherches sur l’économie',
        ]);

        $environment = Category::create([
            'name' => 'Environnement',
            'slug' => 'environnement',
            'description' => 'Développement durable et environnement',
        ]);

        Publication::create([
            'title' => 'Les défis de l’emploi des jeunes diplômés',
            'slug' => 'defis-emploi-jeunes',
            'abstract' => 'Étude sur les obstacles à l’insertion professionnelle.',
            'content' => 'Contenu',
            'author_id' => $author->id,
            'category_id' => $economy->id,
            'status' => 'published',
            'publish_date' => now()->subDays(2),
            'views_count' => 0,
        ]);

        Publication::create([
            'title' => 'Transition énergétique : enjeux et opportunités',
            'slug' => 'transition-energetique',
            'abstract' => 'Analyse des stratégies de transition vers les énergies renouvelables.',
            'content' => 'Contenu',
            'author_id' => $author->id,
            'category_id' => $environment->id,
            'status' => 'published',
            'publish_date' => now()->subDay(),
            'views_count' => 0,
        ]);

        $generator = $this->createMock(ChatGenerationServiceContract::class);
        $generator->method('isEnabled')->willReturn(false);

        $service = new AssistantKnowledgeService(
            $generator,
            app(PublicationQueryServiceContract::class),
            app(EventQueryServiceContract::class),
            app(UserDirectoryServiceContract::class),
        );

        $context = $service->buildContext('Oriente-moi dans les publications de l’institut.');

        $this->assertStringContainsString('Orientation dans nos publications :', $context);
        $this->assertStringContainsString('Publications récentes à proposer en priorité :', $context);
        $this->assertStringContainsString('Les défis de l’emploi des jeunes diplômés', $context);
        $this->assertStringContainsString('Transition énergétique : enjeux et opportunités', $context);
        $this->assertStringContainsString('Catégories publiques disponibles :', $context);
        $this->assertStringContainsString('Économie', $context);
        $this->assertStringContainsString('Environnement', $context);
        $this->assertStringNotContainsString('[Lien', $context);
    }

    public function test_it_builds_a_direct_reply_for_a_targeted_expert_profile(): void
    {
        $moderatorRole = Role::query()->create([
            'name' => 'moderator',
            'guard_name' => 'web',
        ]);

        $expert = User::factory()->create([
            'first_name' => 'Salma',
            'last_name' => 'Bennani',
            'status' => 'active',
            'specialization' => 'Gouvernance publique',
            'bio' => 'Travaille sur les réformes administratives et les politiques publiques.',
            'role_id' => $moderatorRole->id,
        ]);

        $generator = $this->createMock(ChatGenerationServiceContract::class);
        $generator->method('isEnabled')->willReturn(false);

        $service = new AssistantKnowledgeService(
            $generator,
            app(PublicationQueryServiceContract::class),
            app(EventQueryServiceContract::class),
            app(UserDirectoryServiceContract::class),
        );

        $reply = $service->buildDirectReply(
            'Présente-moi cet expert.',
            [],
            [
                'kind' => 'expert',
                'resourceId' => $expert->id,
            ],
        );

        $this->assertIsString($reply);
        $this->assertStringContainsString('Voici cet expert issu de nos données internes.', $reply);
        $this->assertStringContainsString('Nom : Salma Bennani.', $reply);
        $this->assertStringContainsString('Expertise : Gouvernance publique.', $reply);
        $this->assertStringContainsString('Présentation : Travaille sur les réformes administratives', $reply);
    }

    public function test_it_automatically_enables_web_search_for_current_external_office_holders(): void
    {
        $generator = $this->createMock(ChatGenerationServiceContract::class);
        $generator->method('supportsWebSearch')->willReturn(true);

        $service = new AssistantKnowledgeService(
            $generator,
            app(PublicationQueryServiceContract::class),
            app(EventQueryServiceContract::class),
            app(UserDirectoryServiceContract::class),
        );

        $this->assertTrue(
            $service->shouldUseWebSearch('Déjà, c’est quoi le président du Cameroun ?'),
        );
    }

    public function test_it_does_not_force_web_search_for_internal_targeted_contexts(): void
    {
        $generator = $this->createMock(ChatGenerationServiceContract::class);
        $generator->method('supportsWebSearch')->willReturn(true);

        $service = new AssistantKnowledgeService(
            $generator,
            app(PublicationQueryServiceContract::class),
            app(EventQueryServiceContract::class),
            app(UserDirectoryServiceContract::class),
        );

        $this->assertFalse(
            $service->shouldUseWebSearch(
                'Présente-moi cet expert.',
                [],
                [
                    'kind' => 'expert',
                    'resourceId' => 12,
                ],
            ),
        );
    }

    public function test_it_returns_a_direct_reply_for_platform_owner_questions(): void
    {
        $generator = $this->createMock(ChatGenerationServiceContract::class);
        $generator->method('isEnabled')->willReturn(false);

        $service = new AssistantKnowledgeService(
            $generator,
            app(PublicationQueryServiceContract::class),
            app(EventQueryServiceContract::class),
            app(UserDirectoryServiceContract::class),
        );

        $reply = $service->buildDirectReply('Qui est le propriétaire du site ?');

        $this->assertIsString($reply);
        $this->assertStringContainsString('Brondon Jores', $reply);
        $this->assertStringContainsString('https://brondonjores.me', $reply);
        $this->assertStringContainsString('contact@brondonjores.me', $reply);
        $this->assertStringNotContainsString('[', $reply);
    }

    public function test_platform_owner_direct_reply_does_not_leak_from_history_into_an_unrelated_question(): void
    {
        $generator = $this->createMock(ChatGenerationServiceContract::class);
        $generator->method('isEnabled')->willReturn(false);

        $service = new AssistantKnowledgeService(
            $generator,
            app(PublicationQueryServiceContract::class),
            app(EventQueryServiceContract::class),
            app(UserDirectoryServiceContract::class),
        );

        $reply = $service->buildDirectReply(
            'Qui est le président du Cameroun ?',
            [
                [
                    'role' => 'user',
                    'content' => 'Qui est le propriétaire du site ?',
                ],
            ],
        );

        $this->assertNull($reply);
    }

    public function test_web_search_detection_uses_the_current_message_instead_of_leaking_from_history(): void
    {
        $generator = $this->createMock(ChatGenerationServiceContract::class);
        $generator->method('supportsWebSearch')->willReturn(true);

        $service = new AssistantKnowledgeService(
            $generator,
            app(PublicationQueryServiceContract::class),
            app(EventQueryServiceContract::class),
            app(UserDirectoryServiceContract::class),
        );

        $shouldUseWebSearch = $service->shouldUseWebSearch(
            'Merci.',
            [
                [
                    'role' => 'user',
                    'content' => 'Qui est le président du Cameroun ?',
                ],
            ],
        );

        $this->assertFalse($shouldUseWebSearch);
    }

    public function test_internal_context_routing_uses_the_current_message_instead_of_history(): void
    {
        $generator = $this->createMock(ChatGenerationServiceContract::class);
        $generator->method('isEnabled')->willReturn(false);

        $service = new AssistantKnowledgeService(
            $generator,
            app(PublicationQueryServiceContract::class),
            app(EventQueryServiceContract::class),
            app(UserDirectoryServiceContract::class),
        );

        $context = $service->buildContext(
            'Merci.',
            [
                [
                    'role' => 'user',
                    'content' => 'Oriente-moi dans les publications de l’institut.',
                ],
            ],
        );

        $this->assertSame('', $context);
    }
}
