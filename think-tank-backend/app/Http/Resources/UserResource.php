<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canViewSensitive = $this->canViewSensitiveFields($request);
        $roleName = $this->role?->name;

        return [
            'id' => $this->id,
            'username' => $this->username,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'profile_picture' => $this->profile_picture
                ? ($canViewSensitive ? "/api/v1/users/{$this->id}/avatar" : "/api/v1/experts/{$this->id}/avatar")
                : null,
            'bio' => $this->bio,
            'specialization' => $this->specialization,
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            $this->mergeWhen($canViewSensitive, [
                'email' => $this->email,
                'status' => $this->status,
                'role' => [
                    'id' => $this->role?->id,
                    'name' => $roleName,
                ],
                'is_admin' => $roleName === 'admin',
                'is_moderator' => $roleName === 'moderator',
            ]),
        ];
    }

    private function canViewSensitiveFields(Request $request): bool
    {
        $viewer = $request->user();

        return $viewer !== null
            && ($viewer->can('view users') || $viewer->is($this->resource));
    }
}