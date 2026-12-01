<?php

namespace App\Filament\Resources\AITrainingData\Pages;

use App\Filament\Resources\AITrainingData\AITrainingDataResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewAITrainingData extends ViewRecord
{
    protected static string $resource = AITrainingDataResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
