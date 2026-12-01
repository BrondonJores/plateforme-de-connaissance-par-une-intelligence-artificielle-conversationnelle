<?php

namespace App\Services\Polls;

use App\Contracts\Polls\PollQueryServiceContract;
use App\Models\Poll;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PollQueryService implements PollQueryServiceContract
{
    public function paginate(?int $userId, array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->baseQuery($userId);

        if (($filters['filter'] ?? null) === 'active') {
            $query->where('is_active', true)
                ->where(function (Builder $pollQuery) {
                    $pollQuery->whereNull('end_date')
                        ->orWhere('end_date', '>', now());
                });
        }

        $polls = $query
            ->orderByDesc('created_at')
            ->paginate(min(max($perPage, 1), 50));

        return $this->attachOptionAggregatesToPaginator($polls);
    }

    public function findForDisplay(Poll $poll, ?int $userId): Poll
    {
        $poll = $this->baseQuery($userId)
            ->whereKey($poll->getKey())
            ->firstOrFail();

        return $this->attachOptionAggregates($poll);
    }

    public function loadResults(Poll $poll): Poll
    {
        return $this->attachOptionAggregates(
            $poll->load('options')->loadCount('votes'),
        );
    }

    private function baseQuery(?int $userId): Builder
    {
        $query = Poll::query()
            ->with(['creator', 'options'])
            ->withCount('votes');

        if ($userId !== null) {
            $query->withExists([
                'votes as has_voted' => fn (Builder $voteQuery) => $voteQuery->where('user_id', $userId),
            ]);
        }

        return $query;
    }

    private function attachOptionAggregatesToPaginator(LengthAwarePaginator $polls): LengthAwarePaginator
    {
        $polls->getCollection()->transform(
            fn (Poll $poll): Poll => $this->attachOptionAggregates($poll),
        );

        return $polls;
    }

    private function attachOptionAggregates(Poll $poll): Poll
    {
        if (!$poll->relationLoaded('options')) {
            return $poll;
        }

        $totalVotes = (int) $poll->votes_count;

        $poll->options->each(static function ($option) use ($totalVotes): void {
            $option->setAttribute('poll_total_votes', $totalVotes);
        });

        return $poll;
    }
}