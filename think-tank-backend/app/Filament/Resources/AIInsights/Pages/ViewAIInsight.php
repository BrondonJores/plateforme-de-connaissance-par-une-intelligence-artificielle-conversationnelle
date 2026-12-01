<?php

namespace App\Filament\Resources\AIInsights\Pages;

use App\Filament\Resources\AIInsights\AIInsightResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAIInsight extends ViewRecord
{
    protected static string $resource = AIInsightResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
