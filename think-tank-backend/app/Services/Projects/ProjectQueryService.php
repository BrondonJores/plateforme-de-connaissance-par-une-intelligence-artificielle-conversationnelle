<?php

namespace App\Services\Projects;

use App\Contracts\Projects\ProjectQueryServiceContract;
use App\Models\ResearchProject;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProjectQueryService implements ProjectQueryServiceContract
{
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = ResearchProject::query()
            ->with('coordinator')
            ->withCount([
                'members',
                'milestones',
                'milestones as completed_milestones_count' => fn ($milestoneQuery) => $milestoneQuery->where('status', 'completed'),
            ]);

        if (($filters['status'] ?? null) !== null) {
            $query->where('status', $filters['status']);
        }

        if (($filters['filter'] ?? null) === 'active') {
            $query->active();
        }

        return $query->orderBy('created_at', 'desc')
            ->paginate(min($perPage, 50));
    }

    public function findForDisplay(ResearchProject $project): ResearchProject
    {
        return $project->load(['coordinator', 'members', 'milestones'])
            ->loadCount([
                'members',
                'milestones',
                'milestones as completed_milestones_count' => fn ($milestoneQuery) => $milestoneQuery->where('status', 'completed'),
            ]);
    }
}