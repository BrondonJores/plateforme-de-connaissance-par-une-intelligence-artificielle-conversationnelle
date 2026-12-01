<?php

namespace App\Filament\Resources\AITrainingData\Pages;

use App\Filament\Resources\AITrainingData\AITrainingDataResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAITrainingData extends EditRecord
{
    protected static string $resource = AITrainingDataResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
