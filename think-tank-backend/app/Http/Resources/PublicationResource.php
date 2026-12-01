<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'abstract' => $this->abstract,
            'content' => $this->content,
            'status' => $this->status,
            'publish_date' => $this->publish_date?->format('Y-m-d H:i:s'),
            'cover_image' => $this->cover_image ? "/api/v1/publications/{$this->id}/cover" : null,
            'file_attachment' => $this->file_attachment ? "/api/v1/publications/{$this->id}/attachment" : null,
            'views_count' => $this->views_count,
            'ai_summary' => $this->ai_summary,
            'ai_keywords' => $this->ai_keywords,
            'author' => new UserResource($this->whenLoaded('author')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'co_authors' => UserResource::collection($this->whenLoaded('coAuthors')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            'comments_count' => $this->whenCounted('comments'),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'can' => [
                'update' => $request->user()?->can('update', $this->resource),
                'delete' => $request->user()?->can('delete', $this->resource),
            ],
        ];
    }
}
