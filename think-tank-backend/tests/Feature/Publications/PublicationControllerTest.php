<?php

namespace Tests\Feature\Publications;

use App\Models\Category;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PublicationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_publication_index_returns_only_matching_published_publications(): void
    {
        $author = $this->createUser();
        $category = $this->createCategory('Research');
        $otherCategory = $this->createCategory('Other');
        $tag = $this->createTag('AI');
        $otherTag = $this->createTag('Biology');

        $matchingPublication = $this->createPublication($author, $category, [
            'title' => 'Alpha paper',
            'abstract' => 'Alpha abstract',
            'status' => 'published',
        ], [$tag->id]);

        $this->createPublication($author, $category, [
            'title' => 'Alpha draft',
            'abstract' => 'Alpha abstract',
            'status' => 'draft',
        ], [$tag->id]);

        $this->createPublication($author, $otherCategory, [
            'title' => 'Gamma paper',
            'abstract' => 'Gamma abstract',
            'status' => 'published',
        ], [$otherTag->id]);

        $this->getJson("/api/v1/publications?category={$category->id}&tag={$tag->id}&search=Alpha")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $matchingPublication->id);
    }

    public function test_publication_index_can_filter_by_format(): void
    {
        $author = $this->createUser();
        $category = $this->createCategory('Format Research');

        $reportPublication = $this->createPublication($author, $category, [
            'title' => 'Téléchargeable',
            'status' => 'published',
            'file_attachment' => 'publications/files/report.pdf',
        ]);

        $articlePublication = $this->createPublication($author, $category, [
            'title' => 'Sans pièce jointe',
            'status' => 'published',
            'file_attachment' => null,
        ]);

        $this->getJson('/api/v1/publications?format=report')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reportPublication->id);

        $this->getJson('/api/v1/publications?format=article')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $articlePublication->id);
    }

    public function test_publication_resource_exposes_controlled_media_urls(): void
    {
        $author = $this->createUser();
        $category = $this->createCategory('Media');
        $publication = $this->createPublication($author, $category, [
            'status' => 'published',
            'cover_image' => 'publications/covers/cover.jpg',
            'file_attachment' => 'publications/files/report.pdf',
        ]);

        $this->getJson('/api/v1/publications')
            ->assertOk()
            ->assertJsonPath('data.0.cover_image', "/api/v1/publications/{$publication->id}/cover")
            ->assertJsonPath('data.0.file_attachment', "/api/v1/publications/{$publication->id}/attachment");
    }

    public function test_publication_media_endpoints_serve_private_assets_for_published_publications(): void
    {
        Storage::fake('local');

        $author = $this->createUser();
        $category = $this->createCategory('Media Delivery');
        $coverPath = UploadedFile::fake()->image('cover.jpg')->store('publications/covers', 'local');
        $attachmentPath = UploadedFile::fake()->create('report.pdf', 48, 'application/pdf')->store('publications/files', 'local');

        $publication = $this->createPublication($author, $category, [
            'status' => 'published',
            'publish_date' => now()->subDay(),
            'cover_image' => $coverPath,
            'file_attachment' => $attachmentPath,
        ]);

        $coverResponse = $this->get("/api/v1/publications/{$publication->id}/cover")
            ->assertOk();
        $attachmentResponse = $this->get("/api/v1/publications/{$publication->id}/attachment")
            ->assertOk();

        $this->assertStringContainsString('public', (string) $coverResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=86400', (string) $coverResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('public', (string) $attachmentResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=86400', (string) $attachmentResponse->headers->get('Cache-Control'));
    }

    public function test_publication_media_endpoints_hide_unpublished_assets(): void
    {
        Storage::fake('local');

        $author = $this->createUser();
        $category = $this->createCategory('Hidden Media');
        $coverPath = UploadedFile::fake()->image('cover.jpg')->store('publications/covers', 'local');

        $publication = $this->createPublication($author, $category, [
            'status' => 'draft',
            'cover_image' => $coverPath,
        ]);

        $this->get("/api/v1/publications/{$publication->id}/cover")
            ->assertNotFound();
    }

    public function test_show_publication_increments_views_count(): void
    {
        $author = $this->createUser();
        $category = $this->createCategory('Science');
        $publication = $this->createPublication($author, $category, [
            'title' => 'Viewed paper',
            'status' => 'published',
            'views_count' => 0,
        ]);

        $this->getJson("/api/v1/publications/{$publication->slug}")
            ->assertOk()
            ->assertJsonPath('publication.id', $publication->id);

        $this->assertDatabaseHas('publications', [
            'id' => $publication->id,
            'views_count' => 1,
        ]);
    }

    public function test_search_and_taxonomy_publication_endpoints_return_matching_publications(): void
    {
        $author = $this->createUser();
        $category = $this->createCategory('Data Science');
        $otherCategory = $this->createCategory('Policy');
        $tag = $this->createTag('Machine Learning');
        $otherTag = $this->createTag('Economy');

        $matchingPublication = $this->createPublication($author, $category, [
            'title' => 'Predictive systems',
            'abstract' => 'Forecasting with models',
            'status' => 'published',
        ], [$tag->id]);

        $this->createPublication($author, $otherCategory, [
            'title' => 'Budget policy',
            'abstract' => 'Economy update',
            'status' => 'published',
        ], [$otherTag->id]);

        $this->getJson("/api/v1/publications/category/{$category->slug}")
            ->assertOk()
            ->assertJsonPath('publications.data.0.id', $matchingPublication->id);

        $this->getJson('/api/v1/publications/tag/' . rawurlencode($tag->name))
            ->assertOk()
            ->assertJsonPath('publications.data.0.id', $matchingPublication->id);

        $this->getJson('/api/v1/search?q=Predictive')
            ->assertOk()
            ->assertJsonPath('data.0.id', $matchingPublication->id);
    }

    public function test_authenticated_user_can_create_publication_with_relations_and_files(): void
    {
        Storage::fake('public');

        $author = $this->createUser([], ['create publications']);
        $coAuthor = $this->createUser();
        $category = $this->createCategory('Innovation');
        $tag = $this->createTag('AI');

        Sanctum::actingAs($author);

        $response = $this->post('/api/v1/publications', [
            'title' => 'Created paper',
            'abstract' => 'Created abstract',
            'content' => 'Created content',
            'category_id' => $category->id,
            'status' => 'draft',
            'co_authors' => [$coAuthor->id],
            'tags' => [$tag->id],
            'cover_image' => UploadedFile::fake()->image('cover.jpg'),
            'file_attachment' => UploadedFile::fake()->create('paper.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('publication.title', 'Created paper');

        $publication = Publication::query()->where('title', 'Created paper')->firstOrFail();

        $this->assertSame($author->id, $publication->author_id);
        $this->assertStringStartsWith('created-paper-', $publication->slug);
        $this->assertDatabaseHas('co_authors', [
            'publication_id' => $publication->id,
            'user_id' => $coAuthor->id,
        ]);
        $this->assertDatabaseHas('publication_tags', [
            'publication_id' => $publication->id,
            'tag_id' => $tag->id,
        ]);
        $this->assertNotNull($publication->cover_image);
        $this->assertNotNull($publication->file_attachment);
        Storage::disk('public')->assertExists($publication->cover_image);
        Storage::disk('public')->assertExists($publication->file_attachment);
    }

    public function test_author_can_update_publication_and_sync_relations_and_files(): void
    {
        Storage::fake('public');

        $author = $this->createUser([], ['edit own publications']);
        $oldCoAuthor = $this->createUser();
        $newCoAuthor = $this->createUser();
        $category = $this->createCategory('Computing');
        $oldTag = $this->createTag('Old');
        $newTag = $this->createTag('New');
        $oldCover = UploadedFile::fake()->image('old-cover.jpg')->store('publications/covers', 'public');
        $oldFile = UploadedFile::fake()->create('old-paper.pdf', 50, 'application/pdf')->store('publications/files', 'public');

        $publication = $this->createPublication($author, $category, [
            'title' => 'Original paper',
            'status' => 'draft',
            'cover_image' => $oldCover,
            'file_attachment' => $oldFile,
        ], [$oldTag->id], [$oldCoAuthor->id]);

        Sanctum::actingAs($author);

        $response = $this->post("/api/v1/publications/{$publication->id}", [
            '_method' => 'PUT',
            'title' => 'Updated paper',
            'abstract' => 'Updated abstract',
            'content' => 'Updated content',
            'category_id' => $category->id,
            'status' => 'under_review',
            'co_authors' => [$newCoAuthor->id],
            'tags' => [$newTag->id],
            'cover_image' => UploadedFile::fake()->image('new-cover.jpg'),
            'file_attachment' => UploadedFile::fake()->create('new-paper.pdf', 75, 'application/pdf'),
        ], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('publication.title', 'Updated paper');

        $publication = $publication->fresh();

        $this->assertStringStartsWith('updated-paper-', $publication->slug);
        $this->assertSame('under_review', $publication->status);
        $this->assertDatabaseMissing('co_authors', [
            'publication_id' => $publication->id,
            'user_id' => $oldCoAuthor->id,
        ]);
        $this->assertDatabaseHas('co_authors', [
            'publication_id' => $publication->id,
            'user_id' => $newCoAuthor->id,
        ]);
        $this->assertDatabaseMissing('publication_tags', [
            'publication_id' => $publication->id,
            'tag_id' => $oldTag->id,
        ]);
        $this->assertDatabaseHas('publication_tags', [
            'publication_id' => $publication->id,
            'tag_id' => $newTag->id,
        ]);
        Storage::disk('public')->assertMissing($oldCover);
        Storage::disk('public')->assertMissing($oldFile);
        Storage::disk('public')->assertExists($publication->cover_image);
        Storage::disk('public')->assertExists($publication->file_attachment);
    }

    public function test_author_can_delete_publication_and_files(): void
    {
        Storage::fake('public');

        $author = $this->createUser([], ['delete own publications']);
        $category = $this->createCategory('Archives');
        $cover = UploadedFile::fake()->image('delete-cover.jpg')->store('publications/covers', 'public');
        $file = UploadedFile::fake()->create('delete-paper.pdf', 30, 'application/pdf')->store('publications/files', 'public');

        $publication = $this->createPublication($author, $category, [
            'title' => 'Disposable paper',
            'status' => 'draft',
            'cover_image' => $cover,
            'file_attachment' => $file,
        ]);

        Sanctum::actingAs($author);

        $this->deleteJson("/api/v1/publications/{$publication->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Publication supprimée');

        $this->assertDatabaseMissing('publications', [
            'id' => $publication->id,
        ]);
        Storage::disk('public')->assertMissing($cover);
        Storage::disk('public')->assertMissing($file);
    }

    private function createCategory(string $name): Category
    {
        return Category::create([
            'name' => $name,
            'slug' => str()->slug($name) . '-' . uniqid(),
            'description' => $name . ' description',
        ]);
    }

    private function createTag(string $name): Tag
    {
        return Tag::create([
            'name' => $name . '-' . uniqid(),
        ]);
    }

    private function createPublication(
        User $author,
        Category $category,
        array $attributes = [],
        array $tagIds = [],
        array $coAuthorIds = [],
    ): Publication {
        $publication = Publication::create(array_merge([
            'title' => 'Paper ' . uniqid(),
            'slug' => 'paper-' . uniqid(),
            'abstract' => 'Abstract',
            'content' => 'Content',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
            'views_count' => 0,
        ], $attributes));

        if ($tagIds !== []) {
            $publication->tags()->attach($tagIds);
        }

        if ($coAuthorIds !== []) {
            $publication->coAuthors()->attach($coAuthorIds);
        }

        return $publication;
    }
}
