<?php

namespace Tests\Feature\Taxonomies;

use App\Models\Category;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TagControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_index_supports_search_and_popular_sort(): void
    {
        $author = $this->createUser();
        $category = $this->createCategory();
        $popularTag = Tag::create(['name' => 'AI']);
        $otherTag = Tag::create(['name' => 'Analytics']);

        $this->attachPublication($author, $category, $popularTag);
        $this->attachPublication($author, $category, $popularTag);
        $this->attachPublication($author, $category, $otherTag);

        $this->getJson('/api/v1/tags?search=A&sort=popular')
            ->assertOk()
            ->assertJsonPath('tags.0.id', $popularTag->id)
            ->assertJsonPath('tags.1.id', $otherTag->id);
    }

    public function test_popular_route_returns_popular_tags_without_being_shadowed_by_show_route(): void
    {
        $author = $this->createUser();
        $category = $this->createCategory();
        $popularTag = Tag::create(['name' => 'Popular']);
        $regularTag = Tag::create(['name' => 'Regular']);

        $this->attachPublication($author, $category, $popularTag);
        $this->attachPublication($author, $category, $popularTag);
        $this->attachPublication($author, $category, $regularTag);

        $this->getJson('/api/v1/tags/popular?limit=1')
            ->assertOk()
            ->assertJsonCount(1, 'tags')
            ->assertJsonPath('tags.0.id', $popularTag->id);
    }

    public function test_admin_can_create_and_update_tag(): void
    {
        $admin = $this->createUser([], ['manage tags'], 'admin');

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/admin/tags', [
            'name' => 'Neural Networks',
        ]);

        $response->assertCreated()
            ->assertJsonPath('tag.name', 'Neural Networks');

        $tagId = $response->json('tag.id');

        $this->putJson("/api/v1/admin/tags/{$tagId}", [
            'name' => 'Deep Learning',
        ])
            ->assertOk()
            ->assertJsonPath('tag.name', 'Deep Learning');
    }

    public function test_admin_can_delete_tag_and_detach_publications(): void
    {
        $admin = $this->createUser([], ['manage tags'], 'admin');
        $author = $this->createUser();
        $category = $this->createCategory();
        $tag = Tag::create(['name' => 'Disposable']);
        $publication = $this->attachPublication($author, $category, $tag);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/admin/tags/{$tag->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Tag supprimé');

        $this->assertDatabaseMissing('tags', [
            'id' => $tag->id,
        ]);
        $this->assertDatabaseMissing('publication_tags', [
            'publication_id' => $publication->id,
            'tag_id' => $tag->id,
        ]);
    }

    private function createCategory(): Category
    {
        return Category::create([
            'name' => 'Category ' . uniqid(),
            'slug' => 'category-' . uniqid(),
        ]);
    }

    private function attachPublication(User $author, Category $category, Tag $tag): Publication
    {
        $publication = Publication::create([
            'title' => 'Publication ' . uniqid(),
            'slug' => 'publication-' . uniqid(),
            'abstract' => 'Abstract',
            'content' => 'Content',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ]);

        $publication->tags()->attach($tag->id);

        return $publication;
    }
}