<?php

namespace App\Filament\Resources\PollOptions\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PollOptionForm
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
                    ->preload(),

                TextInput::make('option_text')
                    ->label('Texte de l\'option')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),

                TextInput::make('votes_count')
                    ->label('Nombre de votes')
                    ->numeric()
                    ->default(0)
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}
