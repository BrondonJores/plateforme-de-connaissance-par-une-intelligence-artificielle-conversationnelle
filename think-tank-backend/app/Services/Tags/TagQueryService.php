<?php

namespace App\Services\Tags;

use App\Contracts\Tags\TagQueryServiceContract;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Collection;

class TagQueryService implements TagQueryServiceContract
{
    public function all(array $filters = []): Collection
    {
        $query = Tag::query()->withCount('publications');

        if (($filters['search'] ?? null) !== null) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        if (($filters['sort'] ?? null) === 'popular') {
            $query->orderBy('publications_count', 'desc');
        } else {
            $query->orderBy('name', 'asc');
        }

        return $query->get();
    }

    public function findForDisplay(Tag $tag): Tag
    {
        return $tag->loadCount('publications');
    }

    public function popular(int $limit = 20): Collection
    {
        return Tag::query()
            ->withCount('publications')
            ->orderBy('publications_count', 'desc')
            ->limit($limit)
            ->get();
    }
}