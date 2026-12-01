<?php

namespace Tests\Feature\Security;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAndAISecurityTest extends TestCase
{
    use RefreshDatabase;


    public function test_registration_ignores_self_declared_public_profile_fields(): void
    {
        $this->createRole('member');

        $response = $this->postJson('/api/v1/auth/register', [
            'username' => 'claimed-expert',
            'email' => 'claimed@example.test',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'first_name' => 'Leila',
            'last_name' => 'Benyoussef',
            'specialization' => 'Expertise inventee',
            'bio' => 'Bio auto-declaree qui ne doit pas etre conservee.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.username', 'claimed-expert')
            ->assertJsonPath('user.specialization', null)
            ->assertJsonPath('user.bio', null);

        $this->assertDatabaseHas('users', [
            'email' => 'claimed@example.test',
            'specialization' => null,
            'bio' => null,
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create([
            'password' => bcrypt('secret-pass'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
        ])
            ->assertForbidden()
            ->assertJson([
                'message' => 'Votre compte est désactivé',
            ]);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_user_with_ai_permission_cannot_generate_summary_for_another_users_draft_publication(): void
    {
        $author = $this->createUser();
        $requester = $this->createUser([], ['use ai assistant']);

        $publication = Publication::create([
            'title' => 'Hidden draft',
            'slug' => 'hidden-draft',
            'abstract' => 'Draft abstract',
            'content' => 'Draft content',
            'author_id' => $author->id,
            'status' => 'draft',
        ]);

        Sanctum::actingAs($requester);

        $this->postJson('/api/v1/ai/generate-summary', [
            'publication_id' => $publication->id,
        ])->assertForbidden();

        $this->assertDatabaseCount('ai_analyses', 0);
        $this->assertDatabaseHas('publications', [
            'id' => $publication->id,
            'ai_summary' => null,
        ]);
    }
}