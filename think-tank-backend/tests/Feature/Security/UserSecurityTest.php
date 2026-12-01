<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_view_another_user_profile_or_stats_without_permission(): void
    {
        $viewer = $this->createUser();
        $target = $this->createUser();

        Sanctum::actingAs($viewer);

        $this->getJson("/api/v1/users/{$target->id}")->assertForbidden();
        $this->getJson("/api/v1/users/{$target->id}/stats")->assertForbidden();
    }

    public function test_user_cannot_escalate_their_own_role_or_status_without_management_permission(): void
    {
        $memberRole = $this->createRole('member');
        $adminRole = Role::findOrCreate('admin', 'web');
        $user = $this->createUser(['role_id' => $memberRole->id], [], 'member');

        Sanctum::actingAs($user);

        $response = $this->putJson("/api/v1/users/{$user->id}", [
            'first_name' => 'Updated',
            'role_id' => $adminRole->id,
            'status' => 'suspended',
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['role_id', 'status']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role_id' => $memberRole->id,
            'status' => 'active',
            'first_name' => $user->first_name,
        ]);
    }
}