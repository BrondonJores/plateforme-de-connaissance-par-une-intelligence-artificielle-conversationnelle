<?php

namespace App\Filament\Resources\PollOptions\Pages;

use App\Filament\Resources\PollOptions\PollOptionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPollOptions extends ListRecords
{
    protected static string $resource = PollOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
