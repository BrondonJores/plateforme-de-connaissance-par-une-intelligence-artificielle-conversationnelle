<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ForumTopicResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'is_pinned' => $this->is_pinned,
            'views_count' => $this->views_count,
            'creator' => new UserResource($this->whenLoaded('creator')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'replies' => ForumReplyResource::collection($this->whenLoaded('replies')),
            'replies_count' => $this->repliesCount(),
            'last_reply' => new ForumReplyResource($this->whenLoaded('lastReply')),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'can' => [
                'update' => $request->user()?->can('update', $this->resource),
                'delete' => $request->user()?->can('delete', $this->resource),
                'pin' => $request->user()?->can('pin', $this->resource),
            ],
        ];
    }

    private function repliesCount(): int
    {
        if (array_key_exists('replies_count', $this->resource->getAttributes())) {
            return (int) $this->replies_count;
        }

        return $this->relationLoaded('replies') ? $this->replies->count() : 0;
    }
}