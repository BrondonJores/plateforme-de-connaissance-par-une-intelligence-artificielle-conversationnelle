<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AIAnalysisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'analysis_type' => $this->analysis_type,
            'summary' => $this->summary,
            'confidence_score' => $this->confidence_score,
            'publication' => [
                'id' => $this->publication?->id,
                'title' => $this->publication?->title,
            ],
            'user' => [
                'id' => $this->user?->id,
                'username' => $this->user?->username,
            ],
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];

    }
}
