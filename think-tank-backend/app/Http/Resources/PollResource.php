<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class PollResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $this->resolveViewer($request);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'start_date' => $this->start_date->format('Y-m-d H:i:s'),
            'end_date' => $this->end_date?->format('Y-m-d H:i:s'),
            'is_active' => $this->isActive(),
            'total_votes' => $this->totalVotes(),
            'creator' => new UserResource($this->whenLoaded('creator')),
            'options' => PollOptionResource::collection($this->whenLoaded('options')),
            'has_voted' => (bool) ($this->has_voted ?? false),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'can' => [
                'update' => $viewer?->can('update', $this->resource),
                'delete' => $viewer?->can('delete', $this->resource),
                'vote' => $viewer?->can('vote', $this->resource),
            ],
        ];
    }

    private function totalVotes(): int
    {
        if (array_key_exists('votes_count', $this->resource->getAttributes())) {
            return (int) $this->votes_count;
        }

        return $this->relationLoaded('votes') ? $this->votes->count() : 0;
    }

    private function resolveViewer(Request $request)
    {
        $viewer = $request->user() ?? Auth::guard('sanctum')->user();

        if ($viewer !== null) {
            return $viewer;
        }

        $token = $request->bearerToken();

        if (!is_string($token) || trim($token) === '') {
            return null;
        }

        return PersonalAccessToken::findToken($token)?->tokenable;
    }
}
