<?php

namespace App\Contracts\Publications;

use App\Models\Publication;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PublicationQueryServiceContract
{
    public function paginatePublished(array $filters, int $perPage): LengthAwarePaginator;

    public function findBySlugForDisplay(string $slug): Publication;

    public function loadForResponse(Publication $publication): Publication;

    public function paginateByCategory(string $slug, int $perPage = 12): array;

    public function paginateByTag(string $name, int $perPage = 12): array;

    public function searchPublished(?string $term, int $perPage = 12): LengthAwarePaginator;

    public function categories(): Collection;

    public function tags(): Collection;
}