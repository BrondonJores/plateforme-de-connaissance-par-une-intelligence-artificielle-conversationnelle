<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class NotificationCollection extends PaginatedJsonCollection
{
    public function __construct($resource, private readonly int $unreadCount)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'data' => NotificationResource::collection($this->collection),
            'meta' => [
                'total' => $this->total(),
                'per_page' => $this->perPage(),
                'current_page' => $this->currentPage(),
                'last_page' => $this->lastPage(),
                'unread_count' => $this->unreadCount,
            ],
        ];
    }
}