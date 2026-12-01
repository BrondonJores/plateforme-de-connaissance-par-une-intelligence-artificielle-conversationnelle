<?php

namespace App\Services\Events;

use App\Contracts\Events\EventQueryServiceContract;
use App\Models\Event;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class EventQueryService implements EventQueryServiceContract
{
    public function paginate(array $filters, int $perPage, ?int $userId): LengthAwarePaginator
    {
        $query = $this->baseQuery($userId);

        if (($filters['type'] ?? null) !== null && $filters['type'] !== '') {
            $query->where('event_type', $filters['type']);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $searchQuery) use ($search) {
                $searchQuery->where('title', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%')
                    ->orWhere('location', 'like', '%' . $search . '%')
                    ->orWhereHas('organizer', function (Builder $organizerQuery) use ($search) {
                        $organizerQuery->where('username', 'like', '%' . $search . '%')
                            ->orWhere('first_name', 'like', '%' . $search . '%')
                            ->orWhere('last_name', 'like', '%' . $search . '%');
                    });
            });
        }

        if (($filters['filter'] ?? null) === 'upcoming') {
            $query->upcoming();
        } elseif (($filters['filter'] ?? null) === 'past') {
            $query->past();
        } else {
            $query->orderBy('start_datetime', 'desc');
        }

        return $query->paginate(min($perPage, 50));
    }

    public function upcoming(int $perPage, ?int $userId): LengthAwarePaginator
    {
        return $this->baseQuery($userId)
            ->upcoming()
            ->paginate(min($perPage, 50));
    }

    public function searchPublic(?string $term, int $perPage = 6): LengthAwarePaginator
    {
        $search = trim((string) $term);
        $now = Carbon::now();

        return Event::query()
            ->with('organizer')
            ->withCount('participants')
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $searchQuery) use ($search) {
                    $searchQuery->where('title', 'like', '%' . $search . '%')
                        ->orWhere('description', 'like', '%' . $search . '%')
                        ->orWhere('location', 'like', '%' . $search . '%')
                        ->orWhereHas('organizer', function (Builder $organizerQuery) use ($search) {
                            $organizerQuery->where('username', 'like', '%' . $search . '%')
                                ->orWhere('first_name', 'like', '%' . $search . '%')
                                ->orWhere('last_name', 'like', '%' . $search . '%');
                        });
                });
            })
            ->orderByRaw(
                'CASE WHEN start_datetime >= ? THEN 0 ELSE 1 END',
                [$now->toDateTimeString()],
            )
            ->orderByRaw(
                'CASE WHEN start_datetime >= ? THEN start_datetime END asc',
                [$now->toDateTimeString()],
            )
            ->orderByRaw(
                'CASE WHEN start_datetime < ? THEN start_datetime END desc',
                [$now->toDateTimeString()],
            )
            ->paginate(min(max($perPage, 1), 50));
    }

    public function findForDisplay(Event $event, ?int $userId): Event
    {
        $event = Event::query()
            ->with(['organizer', 'participants'])
            ->withCount('participants')
            ->findOrFail($event->id);

        $event->setAttribute(
            'is_registered',
            $userId !== null && $event->participants->contains('id', $userId)
        );

        return $event;
    }

    private function baseQuery(?int $userId): Builder
    {
        $query = Event::query()
            ->with('organizer')
            ->withCount('participants');

        if ($userId !== null) {
            $query->withExists([
                'participants as is_registered' => fn (Builder $participantQuery) => $participantQuery->where('user_id', $userId),
            ]);
        }

        return $query;
    }
}