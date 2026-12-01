<?php

namespace App\Services\Publications;

use App\Contracts\Publications\PublicationManagementServiceContract;
use App\Contracts\Publications\PublicationQueryServiceContract as PublicationQueryService;
use App\Models\Publication;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PublicationManagementService implements PublicationManagementServiceContract
{
    public function __construct(private readonly PublicationQueryService $publications)
    {
    }

    public function create(array $attributes, int $authorId, ?UploadedFile $coverImage = null, ?UploadedFile $fileAttachment = null): Publication
    {
        $coAuthors = Arr::pull($attributes, 'co_authors', []);
        $tags = Arr::pull($attributes, 'tags', []);
        $storedFiles = [];

        $attributes['author_id'] = $authorId;
        $attributes['slug'] = $this->generateSlug($attributes['title']);

        try {
            if ($coverImage !== null) {
                $attributes['cover_image'] = $this->storeFile($coverImage, 'publications/covers');
                $storedFiles[] = $attributes['cover_image'];
            }

            if ($fileAttachment !== null) {
                $attributes['file_attachment'] = $this->storeFile($fileAttachment, 'publications/files');
                $storedFiles[] = $attributes['file_attachment'];
            }

            $publication = DB::transaction(function () use ($attributes, $coAuthors, $tags) {
                $publication = Publication::create($attributes);

                if ($coAuthors !== []) {
                    $publication->coAuthors()->attach($coAuthors);
                }

                if ($tags !== []) {
                    $publication->tags()->attach($tags);
                }

                return $publication;
            });
        } catch (Throwable $throwable) {
            $this->deleteFiles($storedFiles);

            throw $throwable;
        }

        return $this->publications->loadForResponse($publication);
    }

    public function update(
        Publication $publication,
        array $attributes,
        ?UploadedFile $coverImage = null,
        ?UploadedFile $fileAttachment = null,
        bool $syncCoAuthors = false,
        bool $syncTags = false,
    ): Publication {
        $coAuthors = Arr::pull($attributes, 'co_authors', []);
        $tags = Arr::pull($attributes, 'tags', []);
        $newFiles = [];
        $filesToDelete = [];

        if (isset($attributes['title'])) {
            $attributes['slug'] = $this->generateSlug($attributes['title']);
        }

        try {
            if ($coverImage !== null) {
                $attributes['cover_image'] = $this->storeFile($coverImage, 'publications/covers');
                $newFiles[] = $attributes['cover_image'];

                if ($publication->cover_image) {
                    $filesToDelete[] = $publication->cover_image;
                }
            }

            if ($fileAttachment !== null) {
                $attributes['file_attachment'] = $this->storeFile($fileAttachment, 'publications/files');
                $newFiles[] = $attributes['file_attachment'];

                if ($publication->file_attachment) {
                    $filesToDelete[] = $publication->file_attachment;
                }
            }

            DB::transaction(function () use ($publication, $attributes, $coAuthors, $tags, $syncCoAuthors, $syncTags) {
                $publication->update($attributes);

                if ($syncCoAuthors) {
                    $publication->coAuthors()->sync($coAuthors);
                }

                if ($syncTags) {
                    $publication->tags()->sync($tags);
                }
            });
        } catch (Throwable $throwable) {
            $this->deleteFiles($newFiles);

            throw $throwable;
        }

        $this->deleteFiles($filesToDelete);

        return $this->publications->loadForResponse($publication->fresh());
    }

    public function delete(Publication $publication): void
    {
        $filesToDelete = array_values(array_filter([
            $publication->cover_image,
            $publication->file_attachment,
        ]));

        DB::transaction(function () use ($publication) {
            $publication->delete();
        });

        $this->deleteFiles($filesToDelete);
    }

    private function generateSlug(string $title): string
    {
        return Str::slug($title) . '-' . time();
    }

    private function storeFile(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'public');
    }

    private function deleteFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
        }
    }
}