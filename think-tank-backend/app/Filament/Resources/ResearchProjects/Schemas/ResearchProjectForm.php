<?php

namespace App\Filament\Resources\ResearchProjects\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ResearchProjectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informations du projet')
                    ->schema([
                        TextInput::make('title')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Description')
                            ->rows(4)
                            ->columnSpanFull(),

                        Textarea::make('objectives')
                            ->label('Objectifs')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),

                Section::make('Gestion du projet')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('status')
                                    ->label('Statut')
                                    ->options([
                                        'planning' => 'Planification',
                                        'active' => 'Actif',
                                        'completed' => 'Terminé',
                                        'paused' => 'En pause',
                                    ])
                                    ->default('planning')
                                    ->required(),

                                Select::make('coordinator_id')
                                    ->label('Coordinateur')
                                    ->relationship('coordinator', 'username')
                                    ->searchable()
                                    ->preload()
                                    ->default(fn () => auth()->id())
                                    ->required(),
                            ]),

                        Grid::make(2)
                            ->schema([
                                DatePicker::make('start_date')
                                    ->label('Date de début')
                                    ->native(false),

                                DatePicker::make('end_date')
                                    ->label('Date de fin')
                                    ->native(false)
                                    ->after('start_date'),
                            ]),

                        Select::make('members')
                            ->label('Membres')
                            ->relationship('members', 'username')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
