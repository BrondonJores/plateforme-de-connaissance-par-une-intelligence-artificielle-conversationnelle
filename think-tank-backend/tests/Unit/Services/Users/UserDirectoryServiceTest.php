<?php

namespace Tests\Unit\Services\Users;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Event;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\User;
use App\Services\Users\UserDirectoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserDirectoryServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_all_dashboard_counts_for_a_user(): void
    {
        $user = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Tests',
            'slug' => 'tests-' . uniqid(),
        ]);

        Publication::query()->create([
            'title' => 'Publication test',
            'slug' => 'publication-test-' . uniqid(),
            'abstract' => 'Résumé',
            'content' => 'Contenu',
            'author_id' => $user->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ]);

        Comment::query()->create([
            'publication_id' => 1,
            'user_id' => $user->id,
            'contenu' => 'Commentaire',
        ]);

        Event::query()->create([
            'title' => 'Événement test',
            'organizer_id' => $user->id,
            'start_datetime' => now()->addDay(),
            'end_datetime' => now()->addDays(2),
        ]);

        ResearchProject::query()->create([
            'title' => 'Projet test',
            'coordinator_id' => $user->id,
            'status' => 'active',
        ]);

        ForumTopic::query()->create([
            'title' => 'Sujet test',
            'created_by' => $user->id,
        ]);

        ForumReply::query()->create([
            'topic_id' => 1,
            'user_id' => $user->id,
            'content' => 'Réponse test',
        ]);

        $stats = (new UserDirectoryService())->statsFor($user);

        $this->assertSame([
            'publications_count' => 1,
            'comments_count' => 1,
            'events_organized' => 1,
            'projects_coordinated' => 1,
            'forum_topics' => 1,
            'forum_replies' => 1,
        ], $stats);
    }


    public function test_it_treats_only_real_public_footprints_as_public_experts(): void
    {
        $visibleExpert = User::factory()->create([
            'specialization' => 'Economie politique',
            'bio' => 'Profil visible.',
            'status' => 'active',
        ]);
        $selfDeclaredProfile = User::factory()->create([
            'specialization' => 'Usurpation',
            'bio' => 'Profil auto-declare.',
            'status' => 'active',
        ]);
        $category = Category::query()->create([
            'name' => 'Tests publics',
            'slug' => 'tests-publics-' . uniqid(),
        ]);

        Publication::query()->create([
            'title' => 'Publication visible',
            'slug' => 'publication-visible-' . uniqid(),
            'abstract' => 'Resume',
            'content' => 'Contenu',
            'author_id' => $visibleExpert->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ]);

        $service = new UserDirectoryService();

        $this->assertTrue($service->isPublicExpert($visibleExpert));
        $this->assertFalse($service->isPublicExpert($selfDeclaredProfile));
    }
}