<?php

namespace Tests\Unit\Models;

use App\Models\ResearchProject;
use PHPUnit\Framework\TestCase;

class ResearchProjectTest extends TestCase
{
    public function test_it_computes_progress_from_preloaded_counts_without_querying_relations(): void
    {
        $project = new ResearchProject();
        $project->forceFill([
            'milestones_count' => 4,
            'completed_milestones_count' => 3,
        ]);

        $this->assertSame(75, $project->progress);
    }

    public function test_it_returns_zero_progress_when_no_milestones_are_loaded(): void
    {
        $project = new ResearchProject();
        $project->forceFill([
            'milestones_count' => 0,
            'completed_milestones_count' => 0,
        ]);

        $this->assertSame(0, $project->progress);
    }
}