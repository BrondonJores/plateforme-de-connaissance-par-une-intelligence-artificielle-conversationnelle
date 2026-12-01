<?php

namespace App\Services\Polls;

use App\Contracts\Polls\PollManagementServiceContract;
use App\Contracts\Polls\PollQueryServiceContract as PollQueryService;
use App\Exceptions\DuplicatePollVoteException;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class PollManagementService implements PollManagementServiceContract
{
    public function __construct(private readonly PollQueryService $polls)
    {
    }

    public function create(array $attributes, int $creatorId): Poll
    {
        $options = Arr::pull($attributes, 'options', []);

        $poll = DB::transaction(function () use ($attributes, $options, $creatorId) {
            $poll = Poll::create([
                ...$attributes,
                'created_by' => $creatorId,
            ]);

            foreach ($options as $optionText) {
                PollOption::create([
                    'poll_id' => $poll->id,
                    'option_text' => $optionText,
                ]);
            }

            return $poll;
        });

        return $this->polls->findForDisplay($poll, $creatorId);
    }

    public function vote(Poll $poll, int $optionId, int $userId): Poll
    {
        try {
            DB::transaction(function () use ($poll, $optionId, $userId) {
                $option = PollOption::query()
                    ->whereKey($optionId)
                    ->where('poll_id', $poll->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                PollVote::create([
                    'poll_id' => $poll->id,
                    'option_id' => $option->id,
                    'user_id' => $userId,
                ]);

                $option->increment('votes_count');
            });
        } catch (QueryException $exception) {
            if ($this->isDuplicateVoteException($exception)) {
                throw new DuplicatePollVoteException('Vote already recorded for this poll.', 0, $exception);
            }

            throw $exception;
        }

        return $this->polls->findForDisplay($poll, $userId)->setAttribute('has_voted', true);
    }

    private function isDuplicateVoteException(QueryException $exception): bool
    {
        $sqlState = $exception->errorInfo[0] ?? null;
        $driverCode = $exception->errorInfo[1] ?? null;

        if ($sqlState === '23505') {
            return true;
        }

        if ($sqlState === '23000' && (int) $driverCode === 19) {
            return true;
        }

        return false;
    }
}