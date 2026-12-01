<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view publications',
            'create publications',
            'edit own publications',
            'edit all publications',
            'delete own publications',
            'delete all publications',
            'publish publications',
            'view comments',
            'create comments',
            'edit own comments',
            'delete own comments',
            'delete all comments',
            'moderate comments',
            'view events',
            'create events',
            'edit own events',
            'edit all events',
            'delete own events',
            'delete all events',
            'register events',
            'view projects',
            'create projects',
            'edit own projects',
            'edit all projects',
            'delete own projects',
            'delete all projects',
            'manage project members',
            'view forum',
            'create topics',
            'edit own topics',
            'delete own topics',
            'delete all topics',
            'reply topics',
            'moderate forum',
            'pin topics',
            'view polls',
            'create polls',
            'edit own polls',
            'delete own polls',
            'vote polls',
            'view users',
            'create users',
            'edit users',
            'delete users',
            'manage roles',
            'manage categories',
            'manage tags',
            'use ai assistant',
            'view ai analytics',
            'view analytics',
            'view activity logs',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $admin = Role::findOrCreate('admin', 'web');
        $moderator = Role::findOrCreate('moderator', 'web');
        $member = Role::findOrCreate('member', 'web');
        $guest = Role::findOrCreate('guest', 'web');

        $admin->syncPermissions(Permission::all());
        $moderator->syncPermissions([
            'view publications',
            'create publications',
            'edit own publications',
            'edit all publications',
            'delete own publications',
            'delete all publications',
            'publish publications',
            'view comments',
            'create comments',
            'edit own comments',
            'delete own comments',
            'delete all comments',
            'moderate comments',
            'view events',
            'create events',
            'edit own events',
            'edit all events',
            'delete own events',
            'delete all events',
            'register events',
            'view projects',
            'create projects',
            'edit own projects',
            'edit all projects',
            'manage project members',
            'view forum',
            'create topics',
            'edit own topics',
            'delete own topics',
            'delete all topics',
            'reply topics',
            'moderate forum',
            'pin topics',
            'view polls',
            'create polls',
            'vote polls',
            'manage categories',
            'manage tags',
            'use ai assistant',
            'view ai analytics',
            'view analytics',
            'view activity logs',
        ]);
        $member->syncPermissions([
            'view publications',
            'create publications',
            'edit own publications',
            'delete own publications',
            'view comments',
            'create comments',
            'edit own comments',
            'delete own comments',
            'view events',
            'create events',
            'edit own events',
            'delete own events',
            'register events',
            'view projects',
            'create projects',
            'edit own projects',
            'delete own projects',
            'view forum',
            'create topics',
            'edit own topics',
            'delete own topics',
            'reply topics',
            'view polls',
            'vote polls',
            'use ai assistant',
        ]);
        $guest->syncPermissions([
            'view publications',
            'view comments',
            'view events',
            'view projects',
            'view forum',
            'view polls',
        ]);

        User::query()->each(function (User $user): void {
            $roleName = $user->role?->name ?? 'guest';
            $user->syncRoles([$roleName]);
        });
    }
}
