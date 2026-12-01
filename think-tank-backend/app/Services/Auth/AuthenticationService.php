<?php

namespace App\Services\Auth;

use App\Contracts\Auth\AuthenticationServiceContract;
use App\Exceptions\Auth\InactiveAccountException;
use App\Exceptions\Auth\InvalidCredentialsException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AuthenticationService implements AuthenticationServiceContract
{
    public function register(array $attributes): array
    {
        $user = User::create([
            'username' => $attributes['username'],
            'email' => $attributes['email'],
            'password' => Hash::make($attributes['password']),
            'first_name' => $attributes['first_name'] ?? null,
            'last_name' => $attributes['last_name'] ?? null,
        ]);

        $memberRole = Role::query()->where('name', 'member')->first();

        if ($memberRole !== null) {
            $user->forceFill(['role_id' => $memberRole->id])->save();
            $user->assignRole($memberRole->name);
        }

        return [
            'user' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
    }

    public function login(string $email, string $password): array
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        if ($user->status !== 'active') {
            throw new InactiveAccountException;
        }

        return [
            'user' => $user,
            'token' => $user->createToken('auth_token')->plainTextToken,
        ];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }
}