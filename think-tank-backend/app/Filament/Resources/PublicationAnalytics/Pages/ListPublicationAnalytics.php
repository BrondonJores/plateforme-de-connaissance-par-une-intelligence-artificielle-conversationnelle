<?php

namespace App\Filament\Resources\PublicationAnalytics\Pages;

use App\Filament\Resources\PublicationAnalytics\PublicationAnalyticResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPublicationAnalytics extends ListRecords
{
    protected static string $resource = PublicationAnalyticResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
