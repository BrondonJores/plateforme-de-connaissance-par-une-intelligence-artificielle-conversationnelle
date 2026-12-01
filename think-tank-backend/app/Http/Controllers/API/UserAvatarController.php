<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserAvatarController extends Controller
{
    use AuthorizesRequests;

    public function expert(User $user): BinaryFileResponse
    {
        abort_unless($user->status === 'active', 404);
        abort_unless($user->specialization !== null || $user->bio !== null, 404);

        return $this->serveAvatar($user);
    }

    public function user(Request $request, User $user): BinaryFileResponse
    {
        $this->authorize('view', $user);

        return $this->serveAvatar($user);
    }

    private function serveAvatar(User $user): BinaryFileResponse
    {
        abort_if(blank($user->profile_picture), 404);

        $path = ltrim((string) $user->profile_picture, '/');
        $localDisk = Storage::disk('local');
        $publicDisk = Storage::disk('public');

        if ($localDisk->exists($path)) {
            return response()->file($localDisk->path($path), [
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        if ($publicDisk->exists($path)) {
            return response()->file($publicDisk->path($path), [
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        abort(404);
    }
}