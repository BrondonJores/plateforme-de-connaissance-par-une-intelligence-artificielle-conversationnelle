<?php

namespace App\Services\Forums;

use App\Contracts\Forums\ForumTopicQueryServiceContract;
use App\Models\ForumTopic;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ForumTopicQueryService implements ForumTopicQueryServiceContract
{
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = ForumTopic::query()
            ->with(['creator', 'category', 'lastReply.user'])
            ->withCount('replies');

        if (($filters['category'] ?? null) !== null) {
            $query->where('category_id', $filters['category']);
        }

        if (($filters['search'] ?? null) !== null) {
            $query->where('title', 'like', '%' . $filters['search'] . '%');
        }

        return $query->orderBy('is_pinned', 'desc')
            ->orderBy('updated_at', 'desc')
            ->paginate(min($perPage, 50));
    }

    public function findForDisplay(ForumTopic $topic): ForumTopic
    {
        return $topic->fresh()
            ->load(['creator', 'category', 'replies.user', 'lastReply.user'])
            ->loadCount('replies');
    }

    public function loadForSummary(ForumTopic $topic): ForumTopic
    {
        return $topic->fresh()
            ->load(['creator', 'category', 'lastReply.user'])
            ->loadCount('replies');
    }
}