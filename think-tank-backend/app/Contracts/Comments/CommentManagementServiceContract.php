<?php

namespace App\Contracts\Comments;

use App\Models\Comment;

interface CommentManagementServiceContract
{
    public function create(array $attributes, int $userId): Comment;

    public function update(Comment $comment, array $attributes): Comment;

    public function delete(Comment $comment): void;
}