<?php

namespace App\Filament\Resources\Events\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class EventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informations de l\'événement')
                    ->schema([
                        TextInput::make('title')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255),

                        Textarea::make('description')
                            ->label('Description')
                            ->rows(4)
                            ->columnSpanFull(),

                        Grid::make(2)
                            ->schema([
                                Select::make('event_type')
                                    ->label('Type')
                                    ->options([
                                        'conference' => 'Conférence',
                                        'workshop' => 'Workshop',
                                        'debate' => 'Débat',
                                        'webinar' => 'Webinaire',
                                    ])
                                    ->required(),

                                Select::make('organizer_id')
                                    ->label('Organisateur')
                                    ->relationship('organizer', 'username')
                                    ->searchable()
                                    ->preload()
                                    ->default(fn () => auth()->id())
                                    ->required(),
                            ]),
                    ]),

                Section::make('Date et Lieu')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                DateTimePicker::make('start_datetime')
                                    ->label('Date/Heure de début')
                                    ->required()
                                    ->native(false),

                                DateTimePicker::make('end_datetime')
                                    ->label('Date/Heure de fin')
                                    ->required()
                                    ->native(false)
                                    ->after('start_datetime'),
                            ]),

                        TextInput::make('location')
                            ->label('Lieu')
                            ->maxLength(255),

                        TextInput::make('meeting_link')
                            ->label('Lien de réunion (pour webinaire)')
                            ->url()
                            ->maxLength(255),

                        TextInput::make('max_participants')
                            ->label('Nombre maximum de participants')
                            ->numeric()
                            ->minValue(1),
                    ]),
            ]);
    }
}
