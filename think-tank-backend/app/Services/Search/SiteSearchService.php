<?php

namespace App\Services\Search;

use App\Contracts\Events\EventQueryServiceContract;
use App\Contracts\Publications\PublicationQueryServiceContract;
use App\Contracts\Search\SiteSearchServiceContract;
use App\Contracts\Users\UserDirectoryServiceContract;

class SiteSearchService implements SiteSearchServiceContract
{
    public function __construct(
        private readonly PublicationQueryServiceContract $publications,
        private readonly EventQueryServiceContract $events,
        private readonly UserDirectoryServiceContract $users,
    ) {
    }

    public function search(?string $query, array $limits = []): array
    {
        $term = trim((string) $query);
        $publicationLimit = $this->normalizeLimit($limits['publications'] ?? 6);
        $expertLimit = $this->normalizeLimit($limits['experts'] ?? 6);
        $eventLimit = $this->normalizeLimit($limits['events'] ?? 6);

        if ($term === '') {
            return [
                'query' => '',
                'publications' => $this->publications->searchPublished('__empty__', $publicationLimit),
                'experts' => $this->users->paginatePublicExperts(['search' => '__empty__'], $expertLimit),
                'events' => $this->events->searchPublic('__empty__', $eventLimit),
                'total' => 0,
            ];
        }

        $publications = $this->publications->searchPublished($term, $publicationLimit);
        $experts = $this->users->paginatePublicExperts(['search' => $term], $expertLimit);
        $events = $this->events->searchPublic($term, $eventLimit);

        return [
            'query' => $term,
            'publications' => $publications,
            'experts' => $experts,
            'events' => $events,
            'total' => $publications->total() + $experts->total() + $events->total(),
        ];
    }

    private function normalizeLimit(mixed $limit): int
    {
        return min(max((int) $limit, 1), 12);
    }
}