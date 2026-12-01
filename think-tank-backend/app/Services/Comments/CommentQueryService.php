<?php

namespace App\Services\Comments;

use App\Contracts\Comments\CommentQueryServiceContract;
use App\Models\Comment;
use Illuminate\Database\Eloquent\Collection;

class CommentQueryService implements CommentQueryServiceContract
{
    public function forPublication(int $publicationId): Collection
    {
        return Comment::query()
            ->with(['user', 'replies.user'])
            ->withCount('replies')
            ->where('publication_id', $publicationId)
            ->whereNull('parent_id')
            ->latest()
            ->get();
    }

    public function loadForResponse(Comment $comment): Comment
    {
        return $comment->fresh()->load('user');
    }
}