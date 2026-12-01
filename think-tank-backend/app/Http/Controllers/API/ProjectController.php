<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Project\AddProjectMemberRequest;
use App\Http\Requests\Project\StoreProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectCollection;
use App\Http\Resources\ProjectResource;
use App\Models\ResearchProject;
use App\Contracts\Projects\ProjectManagementServiceContract as ProjectManagementService;
use App\Contracts\Projects\ProjectQueryServiceContract as ProjectQueryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, ProjectQueryService $projects): JsonResponse
    {
        $items = $projects->paginate(
            $request->only(['status', 'filter']),
            $request->integer('per_page', 10),
        );

        return response()->json(new ProjectCollection($items));
    }

    public function store(StoreProjectRequest $request, ProjectManagementService $management): JsonResponse
    {
        $project = $management->create($request->validated(), (int) $request->user()->id);

        return response()->json([
            'message' => 'Projet créé',
            'project' => new ProjectResource($project),
        ], 201);
    }

    public function show(ResearchProject $project, ProjectQueryService $projects): JsonResponse
    {
        return response()->json([
            'project' => new ProjectResource($projects->findForDisplay($project)),
        ]);
    }

    public function update(UpdateProjectRequest $request, ResearchProject $project, ProjectManagementService $management): JsonResponse
    {
        $project = $management->update(
            $project,
            $request->validated(),
            $request->has('members'),
        );

        return response()->json([
            'message' => 'Projet mis à jour',
            'project' => new ProjectResource($project),
        ]);
    }

    public function destroy(ResearchProject $project): JsonResponse
    {
        $this->authorize('delete', $project);
        $project->delete();

        return response()->json([
            'message' => 'Projet supprimé',
        ]);
    }

    public function addMember(AddProjectMemberRequest $request, ResearchProject $project, ProjectManagementService $management): JsonResponse
    {
        $project = $management->addMember(
            $project,
            $request->integer('user_id'),
            $request->string('role')->toString(),
        );

        return response()->json([
            'message' => 'Membre ajouté',
            'project' => new ProjectResource($project),
        ]);
    }

    public function removeMember(Request $request, ResearchProject $project, int $userId, ProjectManagementService $management): JsonResponse
    {
        $this->authorize('manageMembers', $project);

        $management->removeMember($project, $userId);

        return response()->json([
            'message' => 'Membre retiré',
        ]);
    }
}