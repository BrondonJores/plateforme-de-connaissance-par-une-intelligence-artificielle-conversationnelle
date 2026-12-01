<?php

namespace App\Services\Comments;

use App\Contracts\Comments\CommentManagementServiceContract;
use App\Contracts\Comments\CommentQueryServiceContract as CommentQueryService;
use App\Models\Comment;

class CommentManagementService implements CommentManagementServiceContract
{
    public function __construct(private readonly CommentQueryService $comments)
    {
    }

    public function create(array $attributes, int $userId): Comment
    {
        $comment = Comment::create([
            ...$attributes,
            'user_id' => $userId,
        ]);

        return $this->comments->loadForResponse($comment);
    }

    public function update(Comment $comment, array $attributes): Comment
    {
        $comment->update($attributes);

        return $comment->fresh();
    }

    public function delete(Comment $comment): void
    {
        $comment->delete();
    }
}