<?php

namespace App\Filament\Resources\UserActivityLogs\Pages;

use App\Filament\Resources\UserActivityLogs\UserActivityLogResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUserActivityLog extends ViewRecord
{
    protected static string $resource = UserActivityLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
