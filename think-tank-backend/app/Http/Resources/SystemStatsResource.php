<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SystemStatsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'database_size' => $this['database_size'],
            'total_storage' => $this['total_storage'],
            'php_version' => $this['php_version'],
            'laravel_version' => $this['laravel_version'],
        ];
    }
}