<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->resetContentTables();

        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            PermissionSeeder::class,
            CategorySeeder::class,
            TagSeeder::class,
            PublicationSeeder::class,
            EventSeeder::class,
            ForumSeeder::class,
            ProjectSeeder::class,
            PollSeeder::class,
            EngagementSeeder::class,
            AISeeder::class,
        ]);
    }

    private function resetContentTables(): void
    {
        $tables = [
            'role_has_permissions',
            'model_has_roles',
            'model_has_permissions',
            'publication_analytics',
            'comments',
            'ai_analyses',
            'ai_conversations',
            'ai_training_data',
            'ai_insights',
            'user_activity_logs',
            'notifications',
            'co_authors',
            'publication_tags',
            'forum_replies',
            'forum_topics',
            'poll_votes',
            'poll_options',
            'polls',
            'event_participants',
            'events',
            'project_milestones',
            'project_members',
            'research_projects',
            'publications',
        ];

        foreach ($tables as $table) {
            DB::table($table)->delete();
        }
    }
}
