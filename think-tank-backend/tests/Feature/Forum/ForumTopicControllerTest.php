<?php

namespace Tests\Feature\Forum;

use App\Models\Category;
use App\Models\ForumTopic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ForumTopicControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_index_filters_topics_by_category_and_search(): void
    {
        $creator = $this->createUser();
        $category = $this->createCategory('Forum Category');
        $otherCategory = $this->createCategory('Other Category');

        $matchingTopic = ForumTopic::create([
            'title' => 'Alpha topic',
            'description' => 'Alpha description',
            'created_by' => $creator->id,
            'category_id' => $category->id,
        ]);

        ForumTopic::create([
            'title' => 'Beta topic',
            'description' => 'Beta description',
            'created_by' => $creator->id,
            'category_id' => $otherCategory->id,
        ]);

        $this->getJson("/api/v1/forum/topics?category={$category->id}&search=Alpha&per_page=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingTopic->id)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_user_with_permission_can_create_topic(): void
    {
        $user = $this->createUser([], ['create topics']);
        $category = $this->createCategory('Ideas');

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/forum/topics', [
            'title' => 'Created topic',
            'description' => 'Created description',
            'category_id' => $category->id,
        ])
            ->assertCreated()
            ->assertJsonPath('topic.title', 'Created topic');

        $this->assertDatabaseHas('forum_topics', [
            'title' => 'Created topic',
            'created_by' => $user->id,
            'category_id' => $category->id,
        ]);
    }

    public function test_show_topic_increments_views_count(): void
    {
        $creator = $this->createUser();
        $topic = ForumTopic::create([
            'title' => 'Viewed topic',
            'description' => 'Viewed description',
            'created_by' => $creator->id,
            'views_count' => 0,
        ]);

        $this->getJson("/api/v1/forum/topics/{$topic->id}")
            ->assertOk()
            ->assertJsonPath('topic.id', $topic->id);

        $this->assertDatabaseHas('forum_topics', [
            'id' => $topic->id,
            'views_count' => 1,
        ]);
    }

    public function test_author_can_update_topic_and_user_with_pin_permission_can_toggle_pin(): void
    {
        $author = $this->createUser([], ['edit own topics']);
        $pinner = $this->createUser([], ['pin topics']);
        $category = $this->createCategory('Topic category');
        $topic = ForumTopic::create([
            'title' => 'Original topic',
            'description' => 'Original description',
            'created_by' => $author->id,
            'category_id' => $category->id,
            'is_pinned' => false,
        ]);

        Sanctum::actingAs($author);

        $this->putJson("/api/v1/forum/topics/{$topic->id}", [
            'title' => 'Updated topic',
            'description' => 'Updated description',
            'category_id' => $category->id,
        ])
            ->assertOk()
            ->assertJsonPath('topic.title', 'Updated topic');

        Sanctum::actingAs($pinner);

        $this->postJson("/api/v1/forum/topics/{$topic->id}/pin")
            ->assertOk()
            ->assertJsonPath('topic.is_pinned', true);
    }

    private function createCategory(string $name): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => str()->slug($name) . '-' . uniqid(),
        ]);
    }
}