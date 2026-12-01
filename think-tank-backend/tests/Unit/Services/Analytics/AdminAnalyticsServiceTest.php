<?php

namespace Tests\Unit\Services\Analytics;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Event;
use App\Models\ForumTopic;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\UserActivityLog;
use App\Services\Analytics\AdminAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AdminAnalyticsServiceTest extends TestCase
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

    public function test_it_returns_dashboard_metrics_with_grouped_counts_and_top_lists(): void
    {
        $admin = $this->createUser([], [], 'admin');
        $contributor = $this->createUser([], [], 'member');
        $category = Category::query()->create([
            'name' => 'Recherche',
            'slug' => 'recherche-' . uniqid(),
        ]);

        $publication = Publication::query()->create([
            'title' => 'Publication de référence',
            'slug' => 'publication-reference-' . uniqid(),
            'abstract' => 'Résumé',
            'content' => 'Contenu',
            'author_id' => $contributor->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
            'views_count' => 25,
        ]);

        Comment::query()->create([
            'publication_id' => $publication->id,
            'user_id' => $contributor->id,
            'contenu' => 'Commentaire analytics',
        ]);

        ForumTopic::query()->create([
            'title' => 'Sujet analytics',
            'created_by' => $contributor->id,
            'category_id' => $category->id,
        ]);

        Event::query()->create([
            'title' => 'Événement analytics',
            'event_type' => 'webinar',
            'organizer_id' => $admin->id,
            'start_datetime' => now()->addDay(),
            'end_datetime' => now()->addDays(2),
        ]);

        ResearchProject::query()->create([
            'title' => 'Projet analytics',
            'coordinator_id' => $admin->id,
            'status' => 'active',
        ]);

        $data = (new AdminAnalyticsService())->dashboard();

        $this->assertSame(2, $data['total_users']);
        $this->assertSame(1, $data['total_publications']);
        $this->assertSame(1, $data['total_events']);
        $this->assertSame(1, $data['total_projects']);
        $this->assertSame(1, $data['total_comments']);
        $this->assertSame(1, $data['total_forum_topics']);
        $this->assertContains(['status' => 'published', 'count' => 1], $data['publications_by_status']);
        $this->assertContains(['name' => 'Recherche', 'count' => 1], $data['publications_by_category']);
        $this->assertContains(['event_type' => 'webinar', 'count' => 1], $data['events_by_type']);
        $this->assertContains(['status' => 'active', 'count' => 1], $data['projects_by_status']);
        $this->assertContains(['name' => 'admin', 'count' => 1], $data['users_by_role']);
        $this->assertContains(['name' => 'member', 'count' => 1], $data['users_by_role']);
        $this->assertSame($publication->id, $data['top_publications'][0]['id']);
        $this->assertSame($contributor->id, $data['top_contributors'][0]['id']);
        $this->assertSame(3, $data['top_contributors'][0]['total_contributions_count']);
    }

    public function test_it_returns_dense_publication_and_activity_series(): void
    {
        $user = $this->createUser();
        $category = Category::query()->create([
            'name' => 'Données',
            'slug' => 'donnees-' . uniqid(),
        ]);

        $publication = Publication::query()->create([
            'title' => 'Publication ancienne',
            'slug' => 'publication-ancienne-' . uniqid(),
            'abstract' => 'Résumé',
            'content' => 'Contenu',
            'author_id' => $user->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
            'views_count' => 12,
        ]);
        $publication->timestamps = false;
        $publication->created_at = now()->subDay();
        $publication->updated_at = now()->subDay();
        $publication->save();

        UserActivityLog::query()->create([
            'user_id' => $user->id,
            'action_type' => 'view',
            'target_type' => 'publication',
            'target_id' => $publication->id,
        ]);
        $activity = UserActivityLog::query()->latest('id')->firstOrFail();
        $activity->timestamps = false;
        $activity->created_at = now()->subDay();
        $activity->updated_at = now()->subDay();
        $activity->save();

        Cache::flush();
        $service = new AdminAnalyticsService();
        $publicationData = $service->publications(3);
        Cache::flush();
        $activityData = $service->activity(3);

        $this->assertCount(3, $publicationData['publications_by_day']);
        $this->assertSame(0, $publicationData['publications_by_day'][0]['count']);
        $this->assertSame(1, $publicationData['publications_by_day'][1]['count']);
        $this->assertSame(0, $publicationData['publications_by_day'][2]['count']);
        $this->assertSame(12, $publicationData['total_views']);
        $this->assertSame($publication->id, $publicationData['most_viewed'][0]['id']);

        $this->assertCount(3, $activityData['activity_by_day']);
        $this->assertSame(0, $activityData['activity_by_day'][0]['count']);
        $this->assertSame(1, $activityData['activity_by_day'][1]['count']);
        $this->assertSame(0, $activityData['activity_by_day'][2]['count']);
        $this->assertContains(['action_type' => 'view', 'count' => 1], $activityData['activity_by_type']);
        $this->assertSame($user->id, $activityData['recent_activity'][0]['user']['id']);
    }

    public function test_it_returns_event_metrics_with_popularity_ranking(): void
    {
        $organizer = $this->createUser();
        $firstParticipant = $this->createUser();
        $secondParticipant = $this->createUser();
        $thirdParticipant = $this->createUser();

        $popularEvent = Event::query()->create([
            'title' => 'Événement populaire',
            'event_type' => 'conference',
            'organizer_id' => $organizer->id,
            'start_datetime' => now()->addDay(),
            'end_datetime' => now()->addDays(2),
            'max_participants' => 10,
        ]);
        $popularEvent->participants()->attach([$firstParticipant->id, $secondParticipant->id]);

        $pastEvent = Event::query()->create([
            'title' => 'Événement passé',
            'event_type' => 'webinar',
            'organizer_id' => $organizer->id,
            'start_datetime' => now()->subDays(3),
            'end_datetime' => now()->subDays(2),
            'max_participants' => 10,
        ]);
        $pastEvent->participants()->attach($thirdParticipant->id);

        $data = (new AdminAnalyticsService())->events();

        $this->assertSame(1, $data['upcoming_events']);
        $this->assertSame(1, $data['past_events']);
        $this->assertSame(3, $data['total_participants']);
        $this->assertContains(['event_type' => 'conference', 'count' => 1], $data['events_by_type']);
        $this->assertContains(['event_type' => 'webinar', 'count' => 1], $data['events_by_type']);
        $this->assertSame($popularEvent->id, $data['most_popular_events'][0]['id']);
        $this->assertSame(2, $data['most_popular_events'][0]['participants_count']);
    }
}