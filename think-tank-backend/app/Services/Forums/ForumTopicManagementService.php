<?php

namespace App\Services\Forums;

use App\Contracts\Forums\ForumTopicManagementServiceContract;
use App\Contracts\Forums\ForumTopicQueryServiceContract as ForumTopicQueryService;
use App\Models\ForumTopic;

class ForumTopicManagementService implements ForumTopicManagementServiceContract
{
    public function __construct(private readonly ForumTopicQueryService $topics)
    {
    }

    public function create(array $attributes, int $creatorId): ForumTopic
    {
        $topic = ForumTopic::create([
            ...$attributes,
            'created_by' => $creatorId,
        ]);

        return $this->topics->loadForSummary($topic);
    }

    public function recordView(ForumTopic $topic): ForumTopic
    {
        $topic->increment('views_count');

        return $this->topics->findForDisplay($topic);
    }

    public function update(ForumTopic $topic, array $attributes): ForumTopic
    {
        $topic->update($attributes);

        return $this->topics->loadForSummary($topic);
    }

    public function togglePin(ForumTopic $topic): ForumTopic
    {
        $topic->update([
            'is_pinned' => ! $topic->is_pinned,
        ]);

        return $this->topics->loadForSummary($topic);
    }

    public function delete(ForumTopic $topic): void
    {
        $topic->delete();
    }
}