<?php

namespace App\Filament\Resources\PollVotes\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PollVoteInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('poll.title')
                    ->label('Poll'),
                TextEntry::make('option.id')
                    ->label('Option'),
                TextEntry::make('user.id')
                    ->label('User'),
                TextEntry::make('voted_at')
                    ->dateTime(),
            ]);
    }
}
