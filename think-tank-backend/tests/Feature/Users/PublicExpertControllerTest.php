<?php

namespace Tests\Feature\Users;

use App\Models\Category;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicExpertControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_experts_endpoint_returns_only_real_public_experts_without_sensitive_fields(): void
    {
        $visibleExpert = $this->createUser([
            'first_name' => 'Sarah',
            'last_name' => 'Mansouri',
            'specialization' => 'Economie politique',
            'bio' => 'Chercheuse senior sur la transformation productive.',
            'status' => 'active',
        ]);
        $this->createPublishedPublication($visibleExpert);

        $this->createUser([
            'first_name' => 'Imane',
            'last_name' => 'Autoproclamee',
            'specialization' => 'Geopolitique',
            'bio' => 'Profil auto-declare sans validation.',
            'status' => 'active',
        ]);

        $this->createUser([
            'first_name' => 'Amine',
            'last_name' => 'Inactive',
            'specialization' => 'Transition energetique',
            'bio' => 'Ne doit pas apparaitre.',
            'status' => 'inactive',
        ]);

        $response = $this->getJson('/api/v1/experts');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $visibleExpert->id)
            ->assertJsonPath('data.0.full_name', 'Sarah Mansouri')
            ->assertJsonPath('data.0.specialization', 'Economie politique')
            ->assertJsonMissingPath('data.0.email')
            ->assertJsonMissingPath('data.0.status');
    }

    public function test_public_experts_endpoint_can_filter_by_specialization_for_validated_public_profiles(): void
    {
        $economyExpert = $this->createUser([
            'first_name' => 'Sarah',
            'last_name' => 'Mansouri',
            'specialization' => 'Economie politique',
            'bio' => 'Profil auto-declare.',
            'status' => 'active',
        ]);
        $this->createPublishedPublication($economyExpert);

        $matchingExpert = $this->createUser([
            'first_name' => 'Amina',
            'last_name' => 'Kettani',
            'specialization' => 'Transition energetique',
            'bio' => 'Profil visible.',
            'status' => 'active',
        ]);
        $this->createPublishedPublication($matchingExpert);

        $this->createUser([
            'first_name' => 'Nadia',
            'last_name' => 'Libre',
            'specialization' => 'Transition energetique',
            'bio' => 'Profil auto-declare sans publication.',
            'status' => 'active',
        ]);

        $this->getJson('/api/v1/experts?specialization=' . urlencode('Transition energetique'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $matchingExpert->id);
    }

    public function test_public_expert_filters_endpoint_ignores_self_declared_profiles_without_public_footprint(): void
    {
        $energyExpert = $this->createUser([
            'specialization' => 'Transition energetique',
            'bio' => 'Profil visible.',
            'status' => 'active',
        ]);
        $this->createPublishedPublication($energyExpert);

        $economyExpert = $this->createUser([
            'specialization' => 'Economie politique',
            'bio' => 'Profil visible.',
            'status' => 'active',
        ]);
        $this->createPublishedPublication($economyExpert);

        $this->createUser([
            'specialization' => 'Usurpation strategique',
            'bio' => 'Profil auto-declare.',
            'status' => 'active',
        ]);

        $this->getJson('/api/v1/experts/filters')
            ->assertOk()
            ->assertJsonCount(2, 'specializations')
            ->assertJsonFragment(['specializations' => ['Transition energetique', 'Economie politique']])
            ->assertJsonMissing(['Usurpation strategique']);
    }

    public function test_public_expert_detail_returns_404_for_self_declared_active_profile_without_public_footprint(): void
    {
        $selfDeclaredProfile = $this->createUser([
            'specialization' => 'Geopolitique',
            'bio' => 'Profil non valide publiquement.',
            'status' => 'active',
        ]);

        $this->getJson("/api/v1/experts/{$selfDeclaredProfile->id}")
            ->assertNotFound();
    }


    private function createPublishedPublication(User $author): Publication
    {
        $category = Category::query()->create([
            'name' => 'Categorie ' . uniqid(),
            'slug' => 'categorie-' . uniqid(),
        ]);

        return Publication::query()->create([
            'title' => 'Publication ' . uniqid(),
            'slug' => 'publication-' . uniqid(),
            'abstract' => 'Resume public.',
            'content' => 'Contenu public.',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ]);
    }
}