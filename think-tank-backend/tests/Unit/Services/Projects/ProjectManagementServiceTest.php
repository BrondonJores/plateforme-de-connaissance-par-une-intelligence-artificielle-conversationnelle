<?php

namespace Tests\Unit\Services\Projects;

use App\Contracts\Projects\ProjectQueryServiceContract;
use App\Models\ResearchProject;
use App\Models\User;
use App\Services\Projects\ProjectManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_project_and_attaches_members_before_loading_it_for_display(): void
    {
        $coordinator = User::factory()->create();
        $memberA = User::factory()->create();
        $memberB = User::factory()->create();

        $query = $this->createMock(ProjectQueryServiceContract::class);
        $query->expects($this->once())
            ->method('findForDisplay')
            ->with($this->isInstanceOf(ResearchProject::class))
            ->willReturnCallback(static fn (ResearchProject $project): ResearchProject => $project->load('members'));

        $service = new ProjectManagementService($query);

        $project = $service->create([
            'title' => 'Projet laboratoire',
            'description' => 'Description',
            'status' => 'active',
            'members' => [$memberA->id, $memberB->id],
        ], $coordinator->id);

        $this->assertSame($coordinator->id, $project->coordinator_id);
        $this->assertDatabaseHas('research_projects', [
            'id' => $project->id,
            'title' => 'Projet laboratoire',
            'coordinator_id' => $coordinator->id,
        ]);
        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'user_id' => $memberA->id,
            'role' => 'researcher',
        ]);
        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'user_id' => $memberB->id,
            'role' => 'researcher',
        ]);
    }

    public function test_it_updates_a_project_and_syncs_members_when_requested(): void
    {
        $coordinator = User::factory()->create();
        $oldMember = User::factory()->create();
        $newMember = User::factory()->create();
        $project = ResearchProject::query()->create([
            'title' => 'Projet initial',
            'status' => 'planning',
            'coordinator_id' => $coordinator->id,
        ]);
        $project->members()->attach($oldMember->id, ['role' => 'researcher']);

        $query = $this->createMock(ProjectQueryServiceContract::class);
        $query->expects($this->once())
            ->method('findForDisplay')
            ->with($this->callback(fn (ResearchProject $project): bool => $project->id === $project->id))
            ->willReturnCallback(static fn (ResearchProject $project): ResearchProject => $project->load('members'));

        $service = new ProjectManagementService($query);

        $updated = $service->update($project, [
            'title' => 'Projet mis à jour',
            'status' => 'active',
            'members' => [$newMember->id],
        ], true);

        $this->assertSame('Projet mis à jour', $updated->title);
        $this->assertDatabaseHas('research_projects', [
            'id' => $project->id,
            'title' => 'Projet mis à jour',
            'status' => 'active',
        ]);
        $this->assertDatabaseMissing('project_members', [
            'project_id' => $project->id,
            'user_id' => $oldMember->id,
        ]);
        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'user_id' => $newMember->id,
        ]);
    }

    public function test_it_can_add_then_remove_a_member(): void
    {
        $coordinator = User::factory()->create();
        $member = User::factory()->create();
        $project = ResearchProject::query()->create([
            'title' => 'Projet équipe',
            'status' => 'active',
            'coordinator_id' => $coordinator->id,
        ]);

        $query = $this->createMock(ProjectQueryServiceContract::class);
        $query->expects($this->once())
            ->method('findForDisplay')
            ->with($this->callback(fn (ResearchProject $loadedProject): bool => $loadedProject->id === $project->id))
            ->willReturnCallback(static fn (ResearchProject $loadedProject): ResearchProject => $loadedProject->load('members'));

        $service = new ProjectManagementService($query);

        $service->addMember($project, $member->id, 'contributor');

        $this->assertDatabaseHas('project_members', [
            'project_id' => $project->id,
            'user_id' => $member->id,
            'role' => 'contributor',
        ]);

        $service->removeMember($project, $member->id);

        $this->assertDatabaseMissing('project_members', [
            'project_id' => $project->id,
            'user_id' => $member->id,
        ]);
    }
}