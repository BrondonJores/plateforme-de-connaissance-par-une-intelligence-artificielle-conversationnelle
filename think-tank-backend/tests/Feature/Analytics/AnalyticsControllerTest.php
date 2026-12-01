<?php

namespace Tests\Feature\Analytics;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnalyticsControllerTest extends TestCase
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

    public function test_user_with_permissions_can_access_admin_analytics_endpoints(): void
    {
        $user = $this->createUser([], ['view analytics', 'view activity logs'], 'admin');

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/analytics/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'total_users',
                'recent' => ['new_users', 'new_publications', 'new_events'],
                'top_publications',
                'top_contributors',
            ]);

        $this->getJson('/api/v1/admin/analytics/publications?period=7')
            ->assertOk()
            ->assertJsonStructure([
                'publications_by_day',
                'total_views',
                'most_viewed',
            ]);

        $this->getJson('/api/v1/admin/analytics/activity?period=7')
            ->assertOk()
            ->assertJsonStructure([
                'activity_by_day',
                'activity_by_type',
                'recent_activity',
            ]);

        $this->getJson('/api/v1/admin/analytics/events')
            ->assertOk()
            ->assertJsonStructure([
                'upcoming_events',
                'past_events',
                'total_participants',
                'events_by_type',
                'most_popular_events',
            ]);
    }

    public function test_user_without_permissions_cannot_access_admin_analytics_dashboard(): void
    {
        $user = $this->createUser();

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/analytics/dashboard')
            ->assertForbidden();
    }

    public function test_user_with_ai_analytics_permission_can_access_ai_analytics(): void
    {
        $user = $this->createUser([], ['view ai analytics']);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/ai/analytics')
            ->assertOk()
            ->assertJsonStructure([
                'total_analyses',
                'total_conversations',
                'analyses_by_type',
                'recent_analyses',
            ]);
    }
}