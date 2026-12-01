<?php

namespace App\Contracts\Forums;

use App\Models\ForumReply;
use App\Models\ForumTopic;
use Illuminate\Database\Eloquent\Collection;

interface ForumReplyQueryServiceContract
{
    public function forTopic(ForumTopic $topic): Collection;

    public function loadForResponse(ForumReply $reply): ForumReply;
}