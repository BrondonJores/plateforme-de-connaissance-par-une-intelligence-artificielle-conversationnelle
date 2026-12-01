<?php

namespace App\Services\Users;

use App\Contracts\Users\UserManagementServiceContract;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserManagementService implements UserManagementServiceContract
{
    public function create(array $attributes): User
    {
        $roleId = (int) Arr::pull($attributes, 'role_id');

        return DB::transaction(function () use ($attributes, $roleId) {
            $user = User::create([
                ...$attributes,
                'password' => Hash::make($attributes['password']),
            ]);

            $this->syncRole($user, $roleId);

            return $user->fresh('role');
        });
    }

    public function update(User $user, array $attributes): User
    {
        $roleId = Arr::has($attributes, 'role_id') ? (int) Arr::pull($attributes, 'role_id') : null;

        return DB::transaction(function () use ($user, $attributes, $roleId) {
            $user->update($attributes);

            if ($roleId !== null) {
                $this->syncRole($user, $roleId);
            }

            return $user->fresh('role');
        });
    }

    private function syncRole(User $user, int $roleId): void
    {
        $role = Role::query()->findOrFail($roleId);

        $user->forceFill(['role_id' => $role->id])->save();

        if (!empty($role->name)) {
            $user->syncRoles([$role->name]);
        }
    }
}