<?php

namespace Tests\Feature\Polls;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PollControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_polls_with_meta(): void
    {
        $creator = User::factory()->create();

        Poll::query()->create([
            'title' => 'Poll A',
            'created_by' => $creator->id,
            'start_date' => now(),
            'is_active' => true,
        ]);
        Poll::query()->create([
            'title' => 'Poll B',
            'created_by' => $creator->id,
            'start_date' => now(),
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/polls?per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(1, 'data');
    }

    public function test_results_endpoint_returns_percentages_for_each_option(): void
    {
        $creator = User::factory()->create();
        $poll = Poll::query()->create([
            'title' => 'Choix budgétaire',
            'created_by' => $creator->id,
            'start_date' => now(),
            'is_active' => true,
        ]);
        $optionA = PollOption::query()->create([
            'poll_id' => $poll->id,
            'option_text' => 'Option A',
            'votes_count' => 2,
        ]);
        $optionB = PollOption::query()->create([
            'poll_id' => $poll->id,
            'option_text' => 'Option B',
            'votes_count' => 1,
        ]);

        foreach (range(1, 3) as $index) {
            $voter = User::factory()->create();
            PollVote::query()->create([
                'poll_id' => $poll->id,
                'option_id' => $index < 3 ? $optionA->id : $optionB->id,
                'user_id' => $voter->id,
            ]);
        }

        $this->getJson("/api/v1/polls/{$poll->id}/results")
            ->assertOk()
            ->assertJsonPath('total_votes', 3)
            ->assertJsonPath('options.0.option_text', 'Option A')
            ->assertJsonPath('options.0.percentage', 66.7)
            ->assertJsonPath('options.1.option_text', 'Option B')
            ->assertJsonPath('options.1.percentage', 33.3);
    }
}