<?php

namespace App\Filament\Resources\AITrainingData\Pages;

use App\Filament\Resources\AITrainingData\AITrainingDataResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAITrainingData extends ListRecords
{
    protected static string $resource = AITrainingDataResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
