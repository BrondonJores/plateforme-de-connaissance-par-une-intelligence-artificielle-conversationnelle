<?php

namespace Tests\Unit\Models;

use App\Models\PollOption;
use PHPUnit\Framework\TestCase;

class PollOptionTest extends TestCase
{
    public function test_it_computes_percentage_from_preloaded_poll_total_votes(): void
    {
        $option = new PollOption();
        $option->forceFill([
            'votes_count' => 2,
            'poll_total_votes' => 3,
        ]);

        $this->assertSame(66.7, $option->percentage);
    }

    public function test_it_returns_zero_percentage_when_no_total_votes_are_available(): void
    {
        $option = new PollOption();
        $option->forceFill([
            'votes_count' => 0,
            'poll_total_votes' => 0,
        ]);

        $this->assertSame(0.0, $option->percentage);
    }
}