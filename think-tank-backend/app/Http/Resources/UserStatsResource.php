<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserStatsResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'publications_count' => (int) $this['publications_count'],
            'comments_count' => (int) $this['comments_count'],
            'events_organized' => (int) $this['events_organized'],
            'projects_coordinated' => (int) $this['projects_coordinated'],
            'forum_topics' => (int) $this['forum_topics'],
            'forum_replies' => (int) $this['forum_replies'],
        ];
    }
}