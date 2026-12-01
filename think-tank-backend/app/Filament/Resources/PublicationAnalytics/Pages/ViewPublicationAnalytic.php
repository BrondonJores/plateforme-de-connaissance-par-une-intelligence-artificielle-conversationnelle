<?php

namespace App\Filament\Resources\PublicationAnalytics\Pages;

use App\Filament\Resources\PublicationAnalytics\PublicationAnalyticResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPublicationAnalytic extends ViewRecord
{
    protected static string $resource = PublicationAnalyticResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
