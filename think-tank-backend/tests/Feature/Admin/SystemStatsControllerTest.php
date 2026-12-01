<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SystemStatsControllerTest extends TestCase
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

    public function test_user_with_analytics_permission_can_access_system_stats(): void
    {
        $user = $this->createUser([], ['view analytics'], 'admin');

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/stats')
            ->assertOk()
            ->assertJsonStructure([
                'database_size',
                'total_storage',
                'php_version',
                'laravel_version',
            ]);
    }

    public function test_user_without_analytics_permission_cannot_access_system_stats(): void
    {
        $user = $this->createUser();

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/stats')
            ->assertForbidden();
    }
}