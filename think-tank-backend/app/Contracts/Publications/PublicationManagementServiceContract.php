<?php

namespace App\Contracts\Publications;

use App\Models\Publication;
use Illuminate\Http\UploadedFile;

interface PublicationManagementServiceContract
{
    public function create(array $attributes, int $authorId, ?UploadedFile $coverImage = null, ?UploadedFile $fileAttachment = null): Publication;

    public function update(
        Publication $publication,
        array $attributes,
        ?UploadedFile $coverImage = null,
        ?UploadedFile $fileAttachment = null,
        bool $syncCoAuthors = false,
        bool $syncTags = false,
    ): Publication;

    public function delete(Publication $publication): void;
}