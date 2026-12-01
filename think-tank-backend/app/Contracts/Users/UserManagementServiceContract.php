<?php

namespace App\Contracts\Users;

use App\Models\User;

interface UserManagementServiceContract
{
    public function create(array $attributes): User;

    public function update(User $user, array $attributes): User;
}