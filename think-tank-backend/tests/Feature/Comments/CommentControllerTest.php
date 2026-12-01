<?php

namespace Tests\Feature\Comments;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Publication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_index_returns_root_comments_with_replies(): void
    {
        $author = $this->createUser();
        $publication = $this->createPublication($author);
        $parent = Comment::create([
            'publication_id' => $publication->id,
            'user_id' => $author->id,
            'contenu' => 'Parent comment',
        ]);
        $reply = Comment::create([
            'publication_id' => $publication->id,
            'user_id' => $author->id,
            'parent_id' => $parent->id,
            'contenu' => 'Reply comment',
        ]);


        $this->getJson("/api/v1/comments/publication/{$publication->id}")
            ->assertOk()
            ->assertJsonCount(1, 'comments')
            ->assertJsonPath('comments.0.id', $parent->id)
            ->assertJsonPath('comments.0.replies.0.id', $reply->id)
            ->assertJsonPath('comments.0.content', 'Parent comment');
    }

    public function test_user_with_permission_can_create_comment(): void
    {
        $user = $this->createUser([], ['create comments']);
        $publication = $this->createPublication($this->createUser());

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/comments', [
            'publication_id' => $publication->id,
            'contenu' => 'Created comment',
        ])
            ->assertCreated()
            ->assertJsonPath('comment.content', 'Created comment');

        $this->assertDatabaseHas('comments', [
            'publication_id' => $publication->id,
            'user_id' => $user->id,
            'contenu' => 'Created comment',
        ]);
    }

    public function test_author_can_update_comment(): void
    {
        $user = $this->createUser([], ['edit own comments']);
        $publication = $this->createPublication($this->createUser());
        $comment = Comment::create([
            'publication_id' => $publication->id,
            'user_id' => $user->id,
            'contenu' => 'Original comment',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/v1/comments/{$comment->id}", [
            'contenu' => 'Updated comment',
        ])
            ->assertOk()
            ->assertJsonPath('comment.content', 'Updated comment');
    }

    public function test_non_owner_cannot_delete_comment_without_permission(): void
    {
        $author = $this->createUser();
        $otherUser = $this->createUser();
        $publication = $this->createPublication($author);
        $comment = Comment::create([
            'publication_id' => $publication->id,
            'user_id' => $author->id,
            'contenu' => 'Protected comment',
        ]);

        Sanctum::actingAs($otherUser);

        $this->deleteJson("/api/v1/comments/{$comment->id}")
            ->assertForbidden();
    }

    private function createPublication($author): Publication
    {
        $category = Category::create([
            'name' => 'Comments category ' . uniqid(),
            'slug' => 'comments-category-' . uniqid(),
        ]);

        return Publication::create([
            'title' => 'Comment publication ' . uniqid(),
            'slug' => 'comment-publication-' . uniqid(),
            'abstract' => 'Abstract',
            'content' => 'Content',
            'author_id' => $author->id,
            'category_id' => $category->id,
            'status' => 'published',
            'publish_date' => now(),
        ]);
    }
}