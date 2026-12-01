<?php

namespace Tests\Unit\Services\Users;

use App\Services\Users\UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_user_with_a_hashed_password_and_synced_role(): void
    {
        $role = $this->createRole('analyste');
        $service = new UserManagementService();

        $user = $service->create([
            'username' => 'analyste_1',
            'email' => 'analyste1@example.test',
            'password' => 'secret-pass',
            'first_name' => 'Amina',
            'last_name' => 'Diallo',
            'role_id' => $role->id,
            'status' => 'active',
        ]);

        $this->assertSame($role->id, $user->role_id);
        $this->assertTrue(Hash::check('secret-pass', $user->getAuthPassword()));
        $this->assertNotSame('secret-pass', $user->getAuthPassword());
        $this->assertTrue($user->hasRole('analyste'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'analyste1@example.test',
            'role_id' => $role->id,
        ]);
    }

    public function test_it_updates_the_user_and_syncs_a_new_role_when_provided(): void
    {
        $oldRole = $this->createRole('membre');
        $newRole = $this->createRole('moderateur');
        $user = $this->createUser([
            'username' => 'compte_test',
            'email' => 'compte@example.test',
            'first_name' => 'Aya',
            'role_id' => $oldRole->id,
        ], [], 'membre');

        $service = new UserManagementService();

        $updated = $service->update($user, [
            'first_name' => 'Aya Updated',
            'status' => 'suspended',
            'role_id' => $newRole->id,
        ]);

        $this->assertSame('Aya Updated', $updated->first_name);
        $this->assertSame('suspended', $updated->status);
        $this->assertSame($newRole->id, $updated->role_id);
        $this->assertTrue($updated->hasRole('moderateur'));
        $this->assertFalse($updated->hasRole('membre'));
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'Aya Updated',
            'status' => 'suspended',
            'role_id' => $newRole->id,
        ]);
    }
}