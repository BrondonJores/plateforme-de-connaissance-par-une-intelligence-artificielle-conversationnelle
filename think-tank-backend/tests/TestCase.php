<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function createRole(string $name, array $permissions = []): Role
    {
        $role = Role::findOrCreate($name, 'web');

        if ($permissions !== []) {
            $resolvedPermissions = array_map(
                static fn (string $permission): Permission => Permission::findOrCreate($permission, 'web'),
                $permissions,
            );

            $role->syncPermissions($resolvedPermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $role;
    }

    protected function createUser(array $attributes = [], array $permissions = [], string $roleName = 'member'): User
    {
        $role = $this->createRole($roleName);

        $user = User::factory()->create(array_merge([
            'role_id' => $role->id,
        ], $attributes));

        $user->syncRoles([$role->name]);

        if ($permissions !== []) {
            $resolvedPermissions = array_map(
                static fn (string $permission): Permission => Permission::findOrCreate($permission, 'web'),
                $permissions,
            );

            $user->givePermissionTo($resolvedPermissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }
}