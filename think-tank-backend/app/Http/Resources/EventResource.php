<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class EventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $this->resolveViewer($request);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'event_type' => $this->event_type,
            'location' => $this->location,
            'meeting_link' => $this->meeting_link,
            'start_datetime' => $this->start_datetime->format('Y-m-d H:i:s'),
            'end_datetime' => $this->end_datetime->format('Y-m-d H:i:s'),
            'max_participants' => $this->max_participants,
            'available_spots' => $this->available_spots,
            'is_full' => $this->isFull(),
            'organizer' => new UserResource($this->whenLoaded('organizer')),
            'participants' => UserResource::collection($this->whenLoaded('participants')),
            'participants_count' => $this->participants_count ?? $this->whenCounted('participants'),
            'is_registered' => (bool) ($this->is_registered ?? false),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'can' => [
                'update' => $viewer?->can('update', $this->resource),
                'delete' => $viewer?->can('delete', $this->resource),
                'register' => $viewer?->can('register', $this->resource),
            ],
        ];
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
