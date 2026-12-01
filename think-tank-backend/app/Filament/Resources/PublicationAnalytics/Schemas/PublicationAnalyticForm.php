<?php

namespace App\Filament\Resources\PublicationAnalytics\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class PublicationAnalyticForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('publication_id')
                    ->label('Publication')
                    ->relationship('publication', 'title')
                    ->required()
                    ->searchable()
                    ->preload(),

                DatePicker::make('date')
                    ->label('Date')
                    ->required()
                    ->default(today())
                    ->native(false),

                Grid::make(3)
                    ->schema([
                        TextInput::make('views')
                            ->label('Vues')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),

                        TextInput::make('shares')
                            ->label('Partages')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),

                        TextInput::make('average_read_time')
                            ->label('Temps de lecture moyen (secondes)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->suffix('s'),
                    ]),
            ]);
    }
}
