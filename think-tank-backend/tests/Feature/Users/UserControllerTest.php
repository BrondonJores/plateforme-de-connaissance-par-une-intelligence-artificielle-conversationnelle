<?php

namespace Tests\Feature\Users;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_fetch_structured_own_stats(): void
    {
        $user = $this->createUser();

        Sanctum::actingAs($user);

        $this->getJson("/api/v1/users/{$user->id}/stats")
            ->assertOk()
            ->assertJsonStructure([
                'publications_count',
                'comments_count',
                'events_organized',
                'projects_coordinated',
                'forum_topics',
                'forum_replies',
            ])
            ->assertJsonPath('publications_count', 0)
            ->assertJsonPath('comments_count', 0)
            ->assertJsonPath('events_organized', 0)
            ->assertJsonPath('projects_coordinated', 0)
            ->assertJsonPath('forum_topics', 0)
            ->assertJsonPath('forum_replies', 0);
    }
}