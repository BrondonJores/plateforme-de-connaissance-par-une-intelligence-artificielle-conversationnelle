<?php

namespace Tests\Unit\Services\Publications;

use App\Contracts\Publications\PublicationQueryServiceContract;
use App\Models\Category;
use App\Models\Publication;
use App\Models\Tag;
use App\Models\User;
use App\Services\Publications\PublicationManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicationManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_publication_with_files_and_relationships_before_loading_the_response(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();
        $coAuthor = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Économie',
            'slug' => 'economie-' . uniqid(),
        ]);
        $tag = Tag::query()->create(['name' => 'Croissance-' . uniqid()]);

        $query = $this->createMock(PublicationQueryServiceContract::class);
        $query->expects($this->once())
            ->method('loadForResponse')
            ->willReturnCallback(static fn (Publication $publication): Publication => $publication->load(['author', 'category', 'tags', 'coAuthors']));

        $service = new PublicationManagementService($query);

        $publication = $service->create([
            'title' => 'Analyse économique',
            'abstract' => 'Résumé publication',
            'content' => 'Contenu complet',
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
            'co_authors' => [$coAuthor->id],
            'tags' => [$tag->id],
        ], $author->id, UploadedFile::fake()->image('cover.jpg'), UploadedFile::fake()->create('paper.pdf', 20, 'application/pdf'));

        $this->assertSame($author->id, $publication->author_id);
        $this->assertSame($category->id, $publication->category_id);
        $this->assertTrue(str_starts_with($publication->slug, 'analyse-economique-'));
        $this->assertDatabaseHas('co_authors', [
            'publication_id' => $publication->id,
            'user_id' => $coAuthor->id,
        ]);
        $this->assertDatabaseHas('publication_tags', [
            'publication_id' => $publication->id,
            'tag_id' => $tag->id,
        ]);
        Storage::disk('public')->assertExists($publication->cover_image);
        Storage::disk('public')->assertExists($publication->file_attachment);
    }

    public function test_it_deletes_the_publication_and_its_files(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();
        $category = Category::query()->create([
            'name' => 'Société',
            'slug' => 'societe-' . uniqid(),
        ]);

        Storage::disk('public')->put('publications/covers/existing-cover.jpg', 'cover');
        Storage::disk('public')->put('publications/files/existing-file.pdf', 'file');

        $publication = Publication::query()->create([
            'title' => 'Publication à supprimer',
            'slug' => 'publication-a-supprimer-' . uniqid(),
            'abstract' => 'Résumé',
            'content' => 'Contenu',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
            'cover_image' => 'publications/covers/existing-cover.jpg',
            'file_attachment' => 'publications/files/existing-file.pdf',
        ]);

        $service = new PublicationManagementService($this->createMock(PublicationQueryServiceContract::class));

        $service->delete($publication);

        $this->assertDatabaseMissing('publications', [
            'id' => $publication->id,
        ]);
        Storage::disk('public')->assertMissing('publications/covers/existing-cover.jpg');
        Storage::disk('public')->assertMissing('publications/files/existing-file.pdf');
    }
}