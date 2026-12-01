<?php

namespace App\Services\Users;

use App\Contracts\Users\UserDirectoryServiceContract;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class UserDirectoryService implements UserDirectoryServiceContract
{
    public function paginate(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = User::query()->with('role');

        $role = trim((string) ($filters['role'] ?? ''));
        if ($role !== '') {
            $query->whereHas('role', function ($roleQuery) use ($role) {
                $roleQuery->where('name', $role);
            });
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $query->where('status', $status);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        return $query->paginate(min(max($perPage, 1), 50));
    }

    public function paginatePublicExperts(array $filters, int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->publicExpertQuery();

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function ($searchQuery) use ($search) {
                $searchQuery->where('username', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('specialization', 'like', "%{$search}%")
                    ->orWhere('bio', 'like', "%{$search}%");
            });
        }

        $specialization = trim((string) ($filters['specialization'] ?? ''));
        if ($specialization !== '') {
            $query->where('specialization', $specialization);
        }

        return $query
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(min(max($perPage, 1), 50));
    }

    public function publicExpertFilters(): array
    {
        return [
            'specializations' => $this->publicExpertQuery()
                ->whereNotNull('specialization')
                ->where('specialization', '!=', '')
                ->distinct()
                ->orderBy('specialization')
                ->pluck('specialization')
                ->values()
                ->all(),
        ];
    }

    public function loadForDisplay(User $user): User
    {
        return $user->loadMissing('role');
    }

    public function loadPublicExpert(User $user): User
    {
        return $this->publicExpertQuery()
            ->whereKey($user->getKey())
            ->firstOrFail();
    }

    public function isPublicExpert(User $user): bool
    {
        return $this->publicExpertQuery()
            ->whereKey($user->getKey())
            ->exists();
    }

    public function statsFor(User $user): array
    {
        $user->loadCount([
            'publications',
            'comments',
            'organizedEvents',
            'coordinatedProjects',
            'forumTopics',
            'forumReplies',
        ]);

        return [
            'publications_count' => $user->publications_count,
            'comments_count' => $user->comments_count,
            'events_organized' => $user->organized_events_count,
            'projects_coordinated' => $user->coordinated_projects_count,
            'forum_topics' => $user->forum_topics_count,
            'forum_replies' => $user->forum_replies_count,
        ];
    }

    private function publicExpertQuery(): Builder
    {
        return User::query()
            ->with('role')
            ->where('status', 'active')
            ->where(function (Builder $expertQuery) {
                $expertQuery->whereHas('publications', function (Builder $publicationQuery) {
                    $publicationQuery->published();
                })->orWhereHas('organizedEvents')
                    ->orWhereHas('coordinatedProjects')
                    ->orWhereHas('role', function (Builder $roleQuery) {
                        $roleQuery->whereIn('name', ['admin', 'moderator']);
                    });
            });
    }
}
