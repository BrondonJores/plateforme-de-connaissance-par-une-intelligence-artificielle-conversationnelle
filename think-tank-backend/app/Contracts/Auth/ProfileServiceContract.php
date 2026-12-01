<?php

namespace App\Contracts\Auth;

use App\Models\User;
use Illuminate\Http\UploadedFile;

interface ProfileServiceContract
{
    public function updateProfile(User $user, array $attributes, ?UploadedFile $profilePicture = null): User;

    public function updatePassword(User $user, string $currentPassword, string $newPassword): void;
}