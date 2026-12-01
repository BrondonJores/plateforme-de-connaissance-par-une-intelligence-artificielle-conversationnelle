<?php

namespace Tests\Feature\Security;

use App\Models\Poll;
use App\Models\PollOption;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PollSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_vote_with_an_option_from_another_poll(): void
    {
        $user = $this->createUser([], ['vote polls']);
        $creator = $this->createUser();
        $poll = Poll::create([
            'title' => 'Poll A',
            'created_by' => $creator->id,
        ]);
        PollOption::create([
            'poll_id' => $poll->id,
            'option_text' => 'Option A1',
        ]);

        $otherPoll = Poll::create([
            'title' => 'Poll B',
            'created_by' => $creator->id,
        ]);
        $otherOption = PollOption::create([
            'poll_id' => $otherPoll->id,
            'option_text' => 'Option B1',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/polls/{$poll->id}/vote", [
            'option_id' => $otherOption->id,
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['option_id']);

        $this->assertDatabaseCount('poll_votes', 0);
    }

    public function test_user_cannot_vote_twice_on_the_same_poll(): void
    {
        $user = $this->createUser([], ['vote polls']);
        $creator = $this->createUser();
        $poll = Poll::create([
            'title' => 'Budget poll',
            'created_by' => $creator->id,
        ]);
        $option = PollOption::create([
            'poll_id' => $poll->id,
            'option_text' => 'Approve',
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/polls/{$poll->id}/vote", [
            'option_id' => $option->id,
        ])->assertOk();

        $this->postJson("/api/v1/polls/{$poll->id}/vote", [
            'option_id' => $option->id,
        ])->assertStatus(409);

        $this->assertDatabaseCount('poll_votes', 1);
        $this->assertDatabaseHas('poll_options', [
            'id' => $option->id,
            'votes_count' => 1,
        ]);
    }


    public function test_public_poll_listing_exposes_vote_capability_for_authenticated_member(): void
    {
        $user = $this->createUser([], ['vote polls']);
        $creator = $this->createUser();
        $poll = Poll::create([
            'title' => 'Transition poll',
            'created_by' => $creator->id,
        ]);
        PollOption::create([
            'poll_id' => $poll->id,
            'option_text' => 'Option A',
        ]);
        PollOption::create([
            'poll_id' => $poll->id,
            'option_text' => 'Option B',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/polls')
            ->assertOk()
            ->assertJsonPath('data.0.id', $poll->id)
            ->assertJsonPath('data.0.can.vote', true)
            ->assertJsonPath('data.0.has_voted', false);
    }

    public function test_public_poll_listing_exposes_vote_capability_for_bearer_token_on_public_route(): void
    {
        $user = $this->createUser([], ['vote polls']);
        $creator = $this->createUser();
        $poll = Poll::create([
            'title' => 'Bearer poll',
            'created_by' => $creator->id,
        ]);
        PollOption::create([
            'poll_id' => $poll->id,
            'option_text' => 'Option A',
        ]);
        PollOption::create([
            'poll_id' => $poll->id,
            'option_text' => 'Option B',
        ]);

        $token = $user->createToken('front')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/polls')
            ->assertOk()
            ->assertJsonPath('data.0.id', $poll->id)
            ->assertJsonPath('data.0.can.vote', true)
            ->assertJsonPath('data.0.has_voted', false);
    }
}
