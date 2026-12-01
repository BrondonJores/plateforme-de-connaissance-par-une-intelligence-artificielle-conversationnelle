<?php

namespace App\Filament\Resources\PollVotes\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class PollVoteForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('poll_id')
                    ->label('Sondage')
                    ->relationship('poll', 'title')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->reactive()
                    ->afterStateUpdated(fn (callable $set) => $set('option_id', null)),

                Select::make('option_id')
                    ->label('Option')
                    ->relationship('option', 'option_text', fn ($query, callable $get) =>
                    $query->where('poll_id', $get('poll_id'))
                    )
                    ->required()
                    ->searchable()
                    ->preload()
                    ->disabled(fn (callable $get) => !$get('poll_id')),

                Select::make('user_id')
                    ->label('Utilisateur')
                    ->relationship('user', 'username')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->default(fn () => auth()->id()),
            ]);
    }
}
