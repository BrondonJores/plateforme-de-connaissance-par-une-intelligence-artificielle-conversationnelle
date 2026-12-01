<?php

namespace Tests\Feature\Taxonomies;

use App\Models\Category;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_index_returns_only_root_categories_with_children(): void
    {
        $root = Category::create([
            'name' => 'Root',
            'slug' => 'root',
        ]);

        $child = Category::create([
            'name' => 'Child',
            'slug' => 'child',
            'parent_id' => $root->id,
        ]);

        Category::create([
            'name' => 'Second root',
            'slug' => 'second-root',
        ]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonPath('categories.0.id', $root->id)
            ->assertJsonPath('categories.0.children.0.id', $child->id);
    }

    public function test_public_show_returns_requested_category(): void
    {
        $category = Category::create([
            'name' => 'Policy',
            'slug' => 'policy',
            'description' => 'Policy description',
        ]);

        $this->getJson("/api/v1/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('category.id', $category->id)
            ->assertJsonPath('category.name', 'Policy');
    }

    public function test_admin_can_create_and_update_category(): void
    {
        $admin = $this->createUser([], ['manage categories'], 'admin');

        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/admin/categories', [
            'name' => 'Data Science',
            'description' => 'Category description',
        ]);

        $response->assertCreated()
            ->assertJsonPath('category.name', 'Data Science');

        $categoryId = $response->json('category.id');

        $this->putJson("/api/v1/admin/categories/{$categoryId}", [
            'name' => 'Applied Data Science',
            'description' => 'Updated description',
        ])
            ->assertOk()
            ->assertJsonPath('category.name', 'Applied Data Science');

        $this->assertDatabaseHas('categories', [
            'id' => $categoryId,
            'slug' => 'applied-data-science',
        ]);
    }

    public function test_admin_cannot_delete_category_with_publications(): void
    {
        $admin = $this->createUser([], ['manage categories'], 'admin');
        $author = $this->createUser();
        $category = Category::create([
            'name' => 'Protected',
            'slug' => 'protected',
        ]);

        Publication::create([
            'title' => 'Attached publication',
            'slug' => 'attached-publication',
            'abstract' => 'Abstract',
            'content' => 'Content',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/admin/categories/{$category->id}")
            ->assertStatus(422)
            ->assertJsonPath('message', 'Impossible de supprimer cette catégorie car elle contient des publications');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_admin_can_delete_empty_category(): void
    {
        $admin = $this->createUser([], ['manage categories'], 'admin');
        $category = Category::create([
            'name' => 'Disposable',
            'slug' => 'disposable',
        ]);

        Sanctum::actingAs($admin);

        $this->deleteJson("/api/v1/admin/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Catégorie supprimée');

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }
}