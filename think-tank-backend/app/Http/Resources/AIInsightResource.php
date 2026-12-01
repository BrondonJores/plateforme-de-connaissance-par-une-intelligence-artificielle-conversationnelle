<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AIInsightResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'insight_type' => $this->insight_type,
            'title' => $this->title,
            'description' => $this->description,
            'related_publications' => $this->related_publications,
            'is_validated' => $this->is_validated,
            'generated_at' => $this->generated_at->format('Y-m-d H:i:s'),
        ];
    }
}
