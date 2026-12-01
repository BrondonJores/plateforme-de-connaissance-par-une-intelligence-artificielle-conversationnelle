<?php

namespace Tests\Feature\Forum;

use App\Models\ForumReply;
use App\Models\ForumTopic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ForumReplyControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_index_returns_topic_replies(): void
    {
        $user = $this->createUser();
        $topic = ForumTopic::create([
            'title' => 'Reply topic',
            'created_by' => $user->id,
        ]);

        $reply = ForumReply::create([
            'topic_id' => $topic->id,
            'user_id' => $user->id,
            'content' => 'First reply',
        ]);

        $this->getJson("/api/v1/forum/topics/{$topic->id}/replies")
            ->assertOk()
            ->assertJsonPath('replies.0.id', $reply->id);
    }

    public function test_user_with_permission_can_create_reply_and_touch_topic(): void
    {
        $user = $this->createUser([], ['reply topics']);
        $topicOwner = $this->createUser();
        $topic = ForumTopic::create([
            'title' => 'Topic to reply',
            'created_by' => $topicOwner->id,
        ]);
        $topic->forceFill(['updated_at' => now()->subMinute()])->save();
        $previousUpdatedAt = $topic->updated_at;

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/forum/replies', [
            'topic_id' => $topic->id,
            'content' => 'Created reply',
        ])
            ->assertCreated()
            ->assertJsonPath('reply.content', 'Created reply');

        $this->assertDatabaseHas('forum_replies', [
            'topic_id' => $topic->id,
            'user_id' => $user->id,
            'content' => 'Created reply',
        ]);
        $this->assertTrue($topic->fresh()->updated_at->gt($previousUpdatedAt));
    }

    public function test_author_can_update_reply(): void
    {
        $user = $this->createUser();
        $topic = ForumTopic::create([
            'title' => 'Update topic',
            'created_by' => $user->id,
        ]);
        $reply = ForumReply::create([
            'topic_id' => $topic->id,
            'user_id' => $user->id,
            'content' => 'Original reply',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/v1/forum/replies/{$reply->id}", [
            'content' => 'Updated reply',
        ])
            ->assertOk()
            ->assertJsonPath('reply.content', 'Updated reply');
    }

    public function test_non_owner_cannot_delete_reply_without_moderation_permission(): void
    {
        $author = $this->createUser();
        $otherUser = $this->createUser();
        $topic = ForumTopic::create([
            'title' => 'Delete topic',
            'created_by' => $author->id,
        ]);
        $reply = ForumReply::create([
            'topic_id' => $topic->id,
            'user_id' => $author->id,
            'content' => 'Protected reply',
        ]);

        Sanctum::actingAs($otherUser);

        $this->deleteJson("/api/v1/forum/replies/{$reply->id}")
            ->assertForbidden();
    }
}