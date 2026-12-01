<?php

namespace App\Filament\Resources\AIInsights\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AIInsightForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informations de l\'insight')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('insight_type')
                                    ->label('Type d\'insight')
                                    ->options([
                                        'trend' => 'Tendance',
                                        'correlation' => 'Corrélation',
                                        'anomaly' => 'Anomalie',
                                        'prediction' => 'Prédiction',
                                        'recommendation' => 'Recommandation',
                                    ])
                                    ->required(),

                                DateTimePicker::make('generated_at')
                                    ->label('Généré le')
                                    ->default(now())
                                    ->native(false),
                            ]),

                        TextInput::make('title')
                            ->label('Titre')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label('Description')
                            ->required()
                            ->rows(5)
                            ->maxLength(5000)
                            ->columnSpanFull(),

                        TagsInput::make('related_publications')
                            ->label('IDs Publications liées')
                            ->placeholder('ID1, ID2, ID3...')
                            ->columnSpanFull(),

                        Toggle::make('is_validated')
                            ->label('Validé')
                            ->default(false)
                            ->helperText('Marquer cet insight comme validé par un humain'),
                    ]),
            ]);
    }
}
