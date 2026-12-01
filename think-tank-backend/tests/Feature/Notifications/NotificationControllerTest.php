<?php

namespace Tests\Feature\Notifications;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_list_notifications_with_unread_filter_and_unread_count(): void
    {
        $user = $this->createUser();

        Notification::create([
            'user_id' => $user->id,
            'type' => 'comment',
            'title' => 'Unread notification',
            'is_read' => false,
        ]);

        Notification::create([
            'user_id' => $user->id,
            'type' => 'mention',
            'title' => 'Read notification',
            'is_read' => true,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/notifications?filter=unread')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Unread notification')
            ->assertJsonPath('meta.unread_count', 1);
    }

    public function test_notifications_index_returns_serialized_fields_and_pagination_meta(): void
    {
        $user = $this->createUser();

        Notification::create([
            'user_id' => $user->id,
            'type' => 'comment',
            'title' => 'Structured notification',
            'message' => 'Message notification',
            'related_url' => '/publications/1',
            'is_read' => false,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/notifications?per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 1)
            ->assertJsonPath('meta.unread_count', 1)
            ->assertJsonPath('data.0.related_url', '/publications/1')
            ->assertJsonPath('data.0.is_read', false)
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'type',
                    'title',
                    'message',
                    'related_url',
                    'is_read',
                    'created_at',
                    'time_ago',
                ]],
                'meta' => [
                    'total',
                    'per_page',
                    'current_page',
                    'last_page',
                    'unread_count',
                ],
            ]);
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $user = $this->createUser();
        $notification = Notification::create([
            'user_id' => $user->id,
            'type' => 'comment',
            'title' => 'Mark me read',
            'is_read' => false,
        ]);

        Sanctum::actingAs($user);

        $this->postJson("/api/v1/notifications/{$notification->id}/read")
            ->assertOk();

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'is_read' => true,
        ]);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $notification = Notification::create([
            'user_id' => $owner->id,
            'type' => 'comment',
            'title' => 'Private notification',
            'is_read' => false,
        ]);

        Sanctum::actingAs($otherUser);

        $this->postJson("/api/v1/notifications/{$notification->id}/read")
            ->assertForbidden();
    }

    public function test_user_can_mark_all_notifications_as_read_and_delete_all(): void
    {
        $user = $this->createUser();

        Notification::create([
            'user_id' => $user->id,
            'type' => 'comment',
            'title' => 'First notification',
            'is_read' => false,
        ]);
        Notification::create([
            'user_id' => $user->id,
            'type' => 'mention',
            'title' => 'Second notification',
            'is_read' => false,
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/notifications/read-all')
            ->assertOk();

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $user->id,
            'is_read' => false,
        ]);

        $this->deleteJson('/api/v1/notifications/all')
            ->assertOk();

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $user->id,
        ]);
    }
}