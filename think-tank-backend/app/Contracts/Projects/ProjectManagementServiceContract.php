<?php

namespace App\Contracts\Projects;

use App\Models\ResearchProject;

interface ProjectManagementServiceContract
{
    public function create(array $attributes, int $coordinatorId): ResearchProject;

    public function update(ResearchProject $project, array $attributes, bool $syncMembers = false): ResearchProject;

    public function addMember(ResearchProject $project, int $userId, string $role): ResearchProject;

    public function removeMember(ResearchProject $project, int $userId): void;
}