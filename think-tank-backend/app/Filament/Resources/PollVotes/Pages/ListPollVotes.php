<?php

namespace App\Filament\Resources\PollVotes\Pages;

use App\Filament\Resources\PollVotes\PollVoteResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPollVotes extends ListRecords
{
    protected static string $resource = PollVoteResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
