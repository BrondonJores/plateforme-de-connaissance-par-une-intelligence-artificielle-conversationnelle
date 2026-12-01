<?php

namespace App\Http\Controllers\API;

use App\Contracts\Users\UserDirectoryServiceContract as UserDirectoryService;
use App\Contracts\Users\UserManagementServiceContract as UserManagementService;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserCollection;
use App\Http\Resources\UserResource;
use App\Http\Resources\UserStatsResource;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    use AuthorizesRequests;

    /**
     * @throws AuthorizationException
     */
    public function index(Request $request, UserDirectoryService $directory): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $users = $directory->paginate(
            $request->only(['role', 'status', 'search']),
            $request->integer('per_page', 15),
        );

        return response()->json(new UserCollection($users));
    }

    public function experts(Request $request, UserDirectoryService $directory): JsonResponse
    {
        $experts = $directory->paginatePublicExperts(
            $request->only(['search', 'specialization']),
            $request->integer('per_page', 12),
        );

        return response()->json(new UserCollection($experts));
    }

    public function expertFilters(UserDirectoryService $directory): JsonResponse
    {
        return response()->json($directory->publicExpertFilters());
    }

    public function expert(User $user, UserDirectoryService $directory): JsonResponse
    {
        abort_unless($directory->isPublicExpert($user), 404);

        return response()->json([
            'user' => new UserResource($directory->loadPublicExpert($user)),
        ]);
    }

    public function show(User $user, UserDirectoryService $directory): JsonResponse
    {
        $this->authorize('view', $user);

        return response()->json([
            'user' => new UserResource($directory->loadForDisplay($user)),
        ]);
    }

    public function store(StoreUserRequest $request, UserManagementService $management): JsonResponse
    {
        $user = $management->create($request->validated());

        return response()->json([
            'message' => 'Utilisateur créé',
            'user' => new UserResource($user),
        ], 201);
    }

    public function update(UpdateUserRequest $request, User $user, UserManagementService $management): JsonResponse
    {
        $this->authorize('update', $user);
        $user = $management->update($user, $request->validated());

        return response()->json([
            'message' => 'Utilisateur mis à jour',
            'user' => new UserResource($user),
        ]);
    }

    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        if ($user->id === auth()->id()) {
            return response()->json([
                'message' => 'Vous ne pouvez pas supprimer votre propre compte',
            ], 422);
        }

        $user->delete();

        return response()->json([
            'message' => 'Utilisateur supprimé',
        ]);
    }

    public function stats(Request $request, User $user, UserDirectoryService $directory): JsonResponse
    {
        $this->authorize('view', $user);

        return response()->json(
            (new UserStatsResource($directory->statsFor($user)))->toArray($request),
        );
    }
}