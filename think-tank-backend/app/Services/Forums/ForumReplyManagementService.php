<?php

namespace App\Services\Forums;

use App\Contracts\Forums\ForumReplyManagementServiceContract;
use App\Contracts\Forums\ForumReplyQueryServiceContract as ForumReplyQueryService;
use App\Models\ForumReply;

class ForumReplyManagementService implements ForumReplyManagementServiceContract
{
    public function __construct(private readonly ForumReplyQueryService $replies)
    {
    }

    public function create(array $attributes, int $userId): ForumReply
    {
        $reply = ForumReply::create([
            ...$attributes,
            'user_id' => $userId,
        ]);

        $reply->topic->touch();

        return $this->replies->loadForResponse($reply);
    }

    public function update(ForumReply $reply, array $attributes): ForumReply
    {
        $reply->update($attributes);

        return $this->replies->loadForResponse($reply);
    }

    public function delete(ForumReply $reply): void
    {
        $reply->delete();
    }
}