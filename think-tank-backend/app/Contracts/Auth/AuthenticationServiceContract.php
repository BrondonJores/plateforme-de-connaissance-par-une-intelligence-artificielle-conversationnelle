<?php

namespace App\Contracts\Auth;

use App\Models\User;

interface AuthenticationServiceContract
{
    public function register(array $attributes): array;

    public function login(string $email, string $password): array;

    public function logout(User $user): void;
}