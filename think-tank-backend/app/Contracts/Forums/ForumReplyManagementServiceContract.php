<?php

namespace App\Contracts\Forums;

use App\Models\ForumReply;

interface ForumReplyManagementServiceContract
{
    public function create(array $attributes, int $userId): ForumReply;

    public function update(ForumReply $reply, array $attributes): ForumReply;

    public function delete(ForumReply $reply): void;
}