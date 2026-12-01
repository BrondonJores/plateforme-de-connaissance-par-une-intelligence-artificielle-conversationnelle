<?php

namespace App\Contracts\Comments;

use App\Models\Comment;
use Illuminate\Database\Eloquent\Collection;

interface CommentQueryServiceContract
{
    public function forPublication(int $publicationId): Collection;

    public function loadForResponse(Comment $comment): Comment;
}