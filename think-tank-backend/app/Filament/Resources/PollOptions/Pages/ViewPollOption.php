<?php

namespace App\Filament\Resources\PollOptions\Pages;

use App\Filament\Resources\PollOptions\PollOptionResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPollOption extends ViewRecord
{
    protected static string $resource = PollOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
