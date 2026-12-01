<?php

namespace App\Filament\Resources\AIInsights\Pages;

use App\Filament\Resources\AIInsights\AIInsightResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAIInsights extends ListRecords
{
    protected static string $resource = AIInsightResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
