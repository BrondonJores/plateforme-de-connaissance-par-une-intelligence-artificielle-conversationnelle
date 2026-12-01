<?php

namespace Tests\Unit\Services\Polls;

use App\Contracts\Polls\PollQueryServiceContract;
use App\Exceptions\DuplicatePollVoteException;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use App\Services\Polls\PollManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PollManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_poll_with_options_before_loading_it_for_display(): void
    {
        $creator = User::factory()->create();

        $query = $this->createMock(PollQueryServiceContract::class);
        $query->expects($this->once())
            ->method('findForDisplay')
            ->with(
                $this->callback(fn (Poll $poll): bool => $poll->created_by === $creator->id),
                $creator->id,
            )
            ->willReturnCallback(static fn (Poll $poll): Poll => $poll->load('options'));

        $service = new PollManagementService($query);

        $poll = $service->create([
            'title' => 'Priorités 2026',
            'description' => 'Choix stratégiques',
            'start_date' => now(),
            'is_active' => true,
            'options' => ['Option A', 'Option B'],
        ], $creator->id);

        $this->assertSame($creator->id, $poll->created_by);
        $this->assertDatabaseHas('polls', [
            'id' => $poll->id,
            'title' => 'Priorités 2026',
            'created_by' => $creator->id,
        ]);
        $this->assertDatabaseHas('poll_options', [
            'poll_id' => $poll->id,
            'option_text' => 'Option A',
        ]);
        $this->assertDatabaseHas('poll_options', [
            'poll_id' => $poll->id,
            'option_text' => 'Option B',
        ]);
    }

    public function test_it_records_a_vote_and_marks_the_poll_as_voted(): void
    {
        $creator = User::factory()->create();
        $voter = User::factory()->create();
        $poll = Poll::query()->create([
            'title' => 'Vote test',
            'created_by' => $creator->id,
            'start_date' => now(),
            'is_active' => true,
        ]);
        $option = PollOption::query()->create([
            'poll_id' => $poll->id,
            'option_text' => 'Choix unique',
        ]);

        $query = $this->createMock(PollQueryServiceContract::class);
        $query->expects($this->once())
            ->method('findForDisplay')
            ->with($poll, $voter->id)
            ->willReturnCallback(static fn (Poll $poll): Poll => $poll->load('options')->loadCount('votes'));

        $service = new PollManagementService($query);

        $result = $service->vote($poll, $option->id, $voter->id);

        $this->assertDatabaseHas('poll_votes', [
            'poll_id' => $poll->id,
            'option_id' => $option->id,
            'user_id' => $voter->id,
        ]);
        $this->assertSame(1, $option->fresh()->votes_count);
        $this->assertTrue((bool) $result->has_voted);
    }

    public function test_it_throws_a_domain_exception_when_the_user_votes_twice(): void
    {
        $creator = User::factory()->create();
        $voter = User::factory()->create();
        $poll = Poll::query()->create([
            'title' => 'Double vote',
            'created_by' => $creator->id,
            'start_date' => now(),
            'is_active' => true,
        ]);
        $option = PollOption::query()->create([
            'poll_id' => $poll->id,
            'option_text' => 'Option unique',
            'votes_count' => 1,
        ]);
        PollVote::query()->create([
            'poll_id' => $poll->id,
            'option_id' => $option->id,
            'user_id' => $voter->id,
        ]);

        $query = $this->createMock(PollQueryServiceContract::class);
        $query->expects($this->never())->method('findForDisplay');

        $service = new PollManagementService($query);

        try {
            $service->vote($poll, $option->id, $voter->id);
            $this->fail('Expected DuplicatePollVoteException to be thrown.');
        } catch (DuplicatePollVoteException) {
            $this->assertSame(1, $option->fresh()->votes_count);
            $this->assertDatabaseCount('poll_votes', 1);
        }
    }
}