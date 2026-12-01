<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicationAnalyticResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date->format('Y-m-d'),
            'views' => $this->views,
            'shares' => $this->shares,
            'average_read_time' => $this->average_read_time,
            'average_read_time_formatted' => gmdate('i:s', $this->average_read_time),
        ];
    }

}
