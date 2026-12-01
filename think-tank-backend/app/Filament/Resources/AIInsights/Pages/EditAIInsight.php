<?php

namespace App\Filament\Resources\AIInsights\Pages;

use App\Filament\Resources\AIInsights\AIInsightResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAIInsight extends EditRecord
{
    protected static string $resource = AIInsightResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
