<?php

namespace App\Services\Projects;

use App\Contracts\Projects\ProjectManagementServiceContract;
use App\Contracts\Projects\ProjectQueryServiceContract as ProjectQueryService;
use App\Models\ResearchProject;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ProjectManagementService implements ProjectManagementServiceContract
{
    public function __construct(private readonly ProjectQueryService $projects)
    {
    }

    public function create(array $attributes, int $coordinatorId): ResearchProject
    {
        $members = Arr::pull($attributes, 'members', []);
        $members = is_array($members) ? $members : [];

        $project = DB::transaction(function () use ($attributes, $members, $coordinatorId) {
            $project = ResearchProject::create([
                ...$attributes,
                'coordinator_id' => $coordinatorId,
            ]);

            if ($members !== []) {
                $project->members()->attach($members, [
                    'role' => 'researcher',
                ]);
            }

            return $project;
        });

        return $this->projects->findForDisplay($project);
    }

    public function update(ResearchProject $project, array $attributes, bool $syncMembers = false): ResearchProject
    {
        $members = Arr::pull($attributes, 'members', []);
        $members = is_array($members) ? $members : [];

        DB::transaction(function () use ($project, $attributes, $members, $syncMembers) {
            $project->update($attributes);

            if ($syncMembers) {
                $project->members()->sync($members);
            }
        });

        return $this->projects->findForDisplay($project->fresh());
    }

    public function addMember(ResearchProject $project, int $userId, string $role): ResearchProject
    {
        $project->members()->attach($userId, [
            'role' => $role,
        ]);

        return $this->projects->findForDisplay($project->fresh());
    }

    public function removeMember(ResearchProject $project, int $userId): void
    {
        $project->members()->detach($userId);
    }
}