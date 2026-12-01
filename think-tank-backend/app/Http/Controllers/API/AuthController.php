<?php

namespace App\Http\Controllers\API;

use App\Exceptions\Auth\InactiveAccountException;
use App\Exceptions\Auth\InvalidCredentialsException;
use App\Exceptions\Auth\InvalidCurrentPasswordException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Contracts\Auth\AuthenticationServiceContract as AuthenticationService;
use App\Contracts\Auth\ProfileServiceContract as ProfileService;
use App\Services\Activity\UserActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function register(
        RegisterRequest $request,
        AuthenticationService $authenticationService,
        UserActivityLogger $activityLogger,
    ): JsonResponse
    {
        $registration = $authenticationService->register($request->validated());
        $user = $registration['user'];
        $token = $registration['token'];

        $activityLogger->log($user, 'create', 'account', $user->id, $request);

        return response()->json([
            'message' => 'Inscription réussie',
            'user' => new UserResource($user->fresh('role')),
            'token' => $token,
        ], 201);
    }

    public function login(
        LoginRequest $request,
        AuthenticationService $authenticationService,
        UserActivityLogger $activityLogger,
    ): JsonResponse
    {
        try {
            $authentication = $authenticationService->login($request->email, $request->password);
        } catch (InvalidCredentialsException) {
            return response()->json([
                'message' => 'Email ou mot de passe incorrect',
            ], 401);
        } catch (InactiveAccountException) {
            return response()->json([
                'message' => 'Votre compte est désactivé',
            ], 403);
        }

        $user = $authentication['user'];
        $token = $authentication['token'];

        $activityLogger->log($user, 'login', 'auth', $user->id, $request);

        return response()->json([
            'message' => 'Connexion réussie',
            'user' => new UserResource($user->fresh('role')),
            'token' => $token,
        ]);
    }

    public function logout(
        Request $request,
        AuthenticationService $authenticationService,
        UserActivityLogger $activityLogger,
    ): JsonResponse
    {
        $user = $request->user();
        $activityLogger->log($user, 'logout', 'auth', $user?->id, $request);
        $authenticationService->logout($request->user());

        return response()->json([
            'message' => 'Déconnexion réussie',
        ]);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()->loadMissing('role')),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request, ProfileService $profileService): JsonResponse
    {
        $user = $profileService->updateProfile(
            $request->user(),
            $request->validated(),
            $request->file('profile_picture')
        );

        return response()->json([
            'message' => 'Profil mis à jour',
            'user' => new UserResource($user->fresh('role')),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request, ProfileService $profileService): JsonResponse
    {
        try {
            $profileService->updatePassword(
                $request->user(),
                $request->current_password,
                $request->password
            );
        } catch (InvalidCurrentPasswordException) {
            return response()->json([
                'message' => 'Le mot de passe actuel est incorrect',
            ], 422);
        }

        return response()->json([
            'message' => 'Mot de passe mis à jour, reconnectez-vous',
        ]);
    }
}
