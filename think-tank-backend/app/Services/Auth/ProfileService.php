<?php

namespace App\Services\Auth;

use App\Contracts\Auth\ProfileServiceContract;
use App\Exceptions\Auth\InvalidCurrentPasswordException;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileService implements ProfileServiceContract
{
    public function updateProfile(User $user, array $attributes, ?UploadedFile $profilePicture = null): User
    {
        if ($profilePicture !== null) {
            if ($user->profile_picture) {
                Storage::disk('public')->delete($user->profile_picture);
            }

            $attributes['profile_picture'] = $profilePicture->store('avatars', 'public');
        }

        $user->update($attributes);

        return $user;
    }

    public function updatePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw new InvalidCurrentPasswordException;
        }

        $user->update([
            'password' => Hash::make($newPassword),
        ]);

        $user->tokens()->delete();
    }
}