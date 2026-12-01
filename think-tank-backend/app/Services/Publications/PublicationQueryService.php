<?php

namespace App\Services\Publications;

use App\Contracts\Publications\PublicationQueryServiceContract;
use App\Models\Category;
use App\Models\Publication;
use App\Models\Tag;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class PublicationQueryService implements PublicationQueryServiceContract
{
    public function paginatePublished(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->publishedQuery();

        if (($filters['category'] ?? null) !== null) {
            $query->where('category_id', $filters['category']);
        }

        if (($filters['tag'] ?? null) !== null) {
            $query->whereHas('tags', function (Builder $builder) use ($filters) {
                $builder->where('tags.id', $filters['tag']);
            });
        }

        if (($filters['search'] ?? null) !== null) {
            $query->where(function (Builder $builder) use ($filters) {
                $builder->where('title', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('abstract', 'like', '%' . $filters['search'] . '%');
            });
        }

        if (($filters['format'] ?? null) === 'report') {
            $query->whereNotNull('file_attachment');
        }

        if (($filters['format'] ?? null) === 'article') {
            $query->whereNull('file_attachment');
        }

        $query->orderBy(
            $filters['sort_by'] ?? 'publish_date',
            $filters['sort_order'] ?? 'desc',
        );

        return $query->paginate($perPage);
    }

    public function findBySlugForDisplay(string $slug): Publication
    {
        $publication = Publication::query()
            ->with([
                'author',
                'category',
                'tags',
                'coAuthors',
                'comments.user',
                'comments.replies.user',
            ])
            ->withCount('comments')
            ->where('slug', $slug)
            ->firstOrFail();

        $publication->incrementViews();

        return $publication;
    }

    public function loadForResponse(Publication $publication): Publication
    {
        return $publication->load(['author', 'category', 'tags', 'coAuthors'])
            ->loadCount('comments');
    }

    public function paginateByCategory(string $slug, int $perPage = 12): array
    {
        $category = Category::query()->where('slug', $slug)->firstOrFail();
        $publications = $this->publishedQuery()
            ->where('category_id', $category->id)
            ->orderBy('publish_date', 'desc')
            ->paginate($perPage);

        return [
            'category' => $category,
            'publications' => $publications,
        ];
    }

    public function paginateByTag(string $name, int $perPage = 12): array
    {
        $tag = Tag::query()->where('name', $name)->firstOrFail();
        $publications = $tag->publications()
            ->with(['author', 'category', 'tags'])
            ->withCount('comments')
            ->published()
            ->orderBy('publish_date', 'desc')
            ->paginate($perPage);

        return [
            'tag' => $tag,
            'publications' => $publications,
        ];
    }

    public function searchPublished(?string $term, int $perPage = 12): LengthAwarePaginator
    {
        return $this->publishedQuery()
            ->where(function (Builder $builder) use ($term) {
                $builder->where('title', 'like', '%' . $term . '%')
                    ->orWhere('abstract', 'like', '%' . $term . '%')
                    ->orWhere('content', 'like', '%' . $term . '%');
            })
            ->orderBy('publish_date', 'desc')
            ->paginate($perPage);
    }

    public function categories(): Collection
    {
        return Category::query()->withCount('publications')->get();
    }

    public function tags(): Collection
    {
        return Tag::query()->withCount('publications')->get();
    }

    private function publishedQuery(): Builder
    {
        return Publication::query()
            ->with(['author', 'category', 'tags'])
            ->withCount('comments')
            ->published();
    }
}