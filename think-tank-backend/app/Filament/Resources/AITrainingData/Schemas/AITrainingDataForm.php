<?php

namespace App\Filament\Resources\AITrainingData\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class AITrainingDataForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Textarea::make('query')
                    ->label('Requête')
                    ->required()
                    ->rows(3)
                    ->maxLength(2000)
                    ->columnSpanFull(),

                Textarea::make('expected_response')
                    ->label('Réponse attendue')
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull(),

                Textarea::make('actual_response')
                    ->label('Réponse actuelle')
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull(),

                Select::make('user_feedback')
                    ->label('Feedback utilisateur')
                    ->options([
                        'positive' => 'Positif',
                        'negative' => 'Négatif',
                        'neutral' => 'Neutre',
                    ])
                    ->nullable(),
            ]);
    }
}
