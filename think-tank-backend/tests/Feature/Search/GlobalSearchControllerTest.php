<?php

namespace Tests\Feature\Search;

use App\Models\Category;
use App\Models\Event;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_returns_results_grouped_by_domain(): void
    {
        $author = $this->createUser([
            'first_name' => 'Sarah',
            'last_name' => 'Mansouri',
            'status' => 'active',
        ]);

        $expert = $this->createUser([
            'first_name' => 'Amina',
            'last_name' => 'Kettani',
            'specialization' => 'Transition énergétique',
            'bio' => 'Analyse des politiques industrielles et climatiques.',
            'status' => 'active',
        ]);

        $this->createUser([
            'first_name' => 'Nadia',
            'last_name' => 'Inactive',
            'specialization' => 'Transition énergétique',
            'bio' => 'Profil non public.',
            'status' => 'inactive',
        ]);

        $category = Category::create([
            'name' => 'Énergie',
            'slug' => 'energie-' . uniqid(),
            'description' => 'Questions énergétiques',
        ]);

        $publication = Publication::create([
            'title' => 'Transition énergétique au Maroc',
            'slug' => 'transition-energetique-' . uniqid(),
            'abstract' => 'Analyse stratégique des trajectoires de décarbonation.',
            'content' => 'Une note sur la transition énergétique et les investissements publics.',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
            'views_count' => 0,
        ]);

        Event::create([
            'title' => 'Forum sur la transition énergétique',
            'description' => 'Débat public sur les trajectoires industrielles et climatiques.',
            'event_type' => 'conference',
            'location' => 'Rabat',
            'meeting_link' => null,
            'start_datetime' => now()->addDays(5),
            'end_datetime' => now()->addDays(5)->addHours(2),
            'organizer_id' => $expert->id,
            'max_participants' => 100,
        ]);

        Event::create([
            'title' => 'Atelier culture',
            'description' => 'Sujet non lié.',
            'event_type' => 'webinar',
            'location' => 'Casablanca',
            'meeting_link' => null,
            'start_datetime' => now()->addDays(8),
            'end_datetime' => now()->addDays(8)->addHours(1),
            'organizer_id' => $author->id,
            'max_participants' => 50,
        ]);

        $response = $this->getJson('/api/v1/search/global?q=transition');

        $response->assertOk()
            ->assertJsonPath('query', 'transition')
            ->assertJsonPath('total', 3)
            ->assertJsonPath('publications.meta.total', 1)
            ->assertJsonPath('publications.data.0.id', $publication->id)
            ->assertJsonPath('experts.meta.total', 1)
            ->assertJsonPath('experts.data.0.id', $expert->id)
            ->assertJsonPath('events.meta.total', 1)
            ->assertJsonPath('events.data.0.title', 'Forum sur la transition énergétique');
    }

    public function test_global_search_returns_empty_sections_for_blank_query(): void
    {
        $this->getJson('/api/v1/search/global?q=')
            ->assertOk()
            ->assertJsonPath('query', '')
            ->assertJsonPath('total', 0)
            ->assertJsonPath('publications.meta.total', 0)
            ->assertJsonPath('experts.meta.total', 0)
            ->assertJsonPath('events.meta.total', 0);
    }
}