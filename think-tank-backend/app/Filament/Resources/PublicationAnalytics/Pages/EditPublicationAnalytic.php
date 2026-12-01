<?php

namespace App\Filament\Resources\PublicationAnalytics\Pages;

use App\Filament\Resources\PublicationAnalytics\PublicationAnalyticResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditPublicationAnalytic extends EditRecord
{
    protected static string $resource = PublicationAnalyticResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
