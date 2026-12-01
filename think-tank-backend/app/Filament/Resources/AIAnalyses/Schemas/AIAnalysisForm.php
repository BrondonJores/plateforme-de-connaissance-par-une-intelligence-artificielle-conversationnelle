<?php

namespace App\Filament\Resources\AIAnalyses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AIAnalysisForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informations de l\'analyse')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('publication_id')
                                    ->label('Publication')
                                    ->relationship('publication', 'title')
                                    ->searchable()
                                    ->preload()
                                    ->nullable(),

                                Select::make('user_id')
                                    ->label('Utilisateur')
                                    ->relationship('user', 'username')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->default(fn () => auth()->id()),
                            ]),

                        Select::make('analysis_type')
                            ->label('Type d\'analyse')
                            ->options([
                                'sentiment' => 'Analyse de sentiment',
                                'summarization' => 'Résumé',
                                'keyword_extraction' => 'Extraction de mots-clés',
                                'topic_modeling' => 'Modélisation de sujet',
                                'similarity' => 'Similarité',
                                'plagiarism' => 'Détection de plagiat',
                            ])
                            ->required(),
                    ]),

                Section::make('Données')
                    ->schema([
                        Textarea::make('input_data')
                            ->label('Données d\'entrée')
                            ->rows(4)
                            ->columnSpanFull()
                            ->disabled()
                            ->dehydrated(false),

                        Textarea::make('ai_response')
                            ->label('Réponse IA')
                            ->rows(4)
                            ->columnSpanFull()
                            ->disabled()
                            ->dehydrated(false),

                        Textarea::make('summary')
                            ->label('Résumé')
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('confidence_score')
                            ->label('Score de confiance')
                            ->numeric()
                            ->suffix('%')
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.01),
                    ]),
            ]);
    }
}
