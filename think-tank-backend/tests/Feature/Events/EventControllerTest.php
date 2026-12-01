<?php

namespace Tests\Feature\Events;

use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EventControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_upcoming_route_is_not_captured_by_the_show_route(): void
    {
        Event::query()->create([
            'title' => 'Atelier futur',
            'event_type' => 'workshop',
            'start_datetime' => now()->addDay(),
            'end_datetime' => now()->addDays(2),
        ]);

        Event::query()->create([
            'title' => 'Atelier passé',
            'event_type' => 'workshop',
            'start_datetime' => now()->subDays(2),
            'end_datetime' => now()->subDay(),
        ]);

        $this->getJson('/api/v1/events/upcoming')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Atelier futur');
    }

    public function test_public_events_index_can_filter_by_search_and_type(): void
    {
        $organizer = $this->createUser([
            'first_name' => 'Sarah',
            'last_name' => 'Mansouri',
        ]);

        Event::query()->create([
            'title' => 'Forum sur la transition énergétique',
            'description' => 'Analyse des arbitrages industriels.',
            'event_type' => 'conference',
            'organizer_id' => $organizer->id,
            'start_datetime' => now()->addDays(2),
            'end_datetime' => now()->addDays(2)->addHours(2),
        ]);

        Event::query()->create([
            'title' => 'Atelier innovation publique',
            'description' => 'Sujet distinct.',
            'event_type' => 'workshop',
            'start_datetime' => now()->addDays(5),
            'end_datetime' => now()->addDays(5)->addHours(2),
        ]);

        $this->getJson('/api/v1/events?search=transition&type=conference')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Forum sur la transition énergétique');
    }

    public function test_user_cannot_register_for_a_full_event(): void
    {
        $creator = $this->createUser();
        $registeredUser = $this->createUser();
        $candidate = $this->createUser([], ['register events']);
        $event = Event::query()->create([
            'title' => 'Événement complet',
            'event_type' => 'webinar',
            'organizer_id' => $creator->id,
            'start_datetime' => now()->addDay(),
            'end_datetime' => now()->addDays(2),
            'max_participants' => 1,
        ]);
        $event->participants()->attach($registeredUser->id, [
            'attendance_status' => 'registered',
        ]);

        Sanctum::actingAs($candidate);

        $this->postJson("/api/v1/events/{$event->id}/register")
            ->assertForbidden();
    }
    public function test_public_event_show_marks_authenticated_participant_as_registered_via_bearer_token(): void
    {
        $organizer = $this->createUser();
        $viewer = $this->createUser([], ['register events']);

        $event = Event::query()->create([
            'title' => 'Atelier capacite publique',
            'event_type' => 'workshop',
            'organizer_id' => $organizer->id,
            'start_datetime' => now()->addDays(3),
            'end_datetime' => now()->addDays(3)->addHours(2),
        ]);

        $event->participants()->attach($viewer->id, [
            'attendance_status' => 'registered',
        ]);

        $token = $viewer->createToken('front')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/events/' . $event->id)
            ->assertOk()
            ->assertJsonPath('event.id', $event->id)
            ->assertJsonPath('event.is_registered', true)
            ->assertJsonPath('event.can.register', false);
    }
}
