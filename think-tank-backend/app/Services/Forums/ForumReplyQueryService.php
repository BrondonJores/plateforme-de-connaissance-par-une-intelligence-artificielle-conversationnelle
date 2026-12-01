<?php

namespace App\Services\Forums;

use App\Contracts\Forums\ForumReplyQueryServiceContract;
use App\Models\ForumReply;
use App\Models\ForumTopic;
use Illuminate\Database\Eloquent\Collection;

class ForumReplyQueryService implements ForumReplyQueryServiceContract
{
    public function forTopic(ForumTopic $topic): Collection
    {
        return $topic->replies()
            ->with('user')
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function loadForResponse(ForumReply $reply): ForumReply
    {
        return $reply->fresh()->load('user');
    }
}