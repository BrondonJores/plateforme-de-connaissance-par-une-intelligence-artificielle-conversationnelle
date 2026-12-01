<?php

namespace App\Filament\Resources\AIConversations\Schemas;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class AIConversationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('user_id')
                    ->label('Utilisateur')
                    ->relationship('user', 'username')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->default(fn () => auth()->id()),

                TextInput::make('session_id')
                    ->label('ID de session')
                    ->required()
                    ->maxLength(100)
                    ->default(fn () => Str::uuid()),

                Textarea::make('message')
                    ->label('Message utilisateur')
                    ->required()
                    ->rows(3)
                    ->maxLength(5000)
                    ->columnSpanFull(),

                Textarea::make('response')
                    ->label('Réponse IA')
                    ->rows(4)
                    ->maxLength(10000)
                    ->columnSpanFull(),

                KeyValue::make('context')
                    ->label('Contexte')
                    ->keyLabel('Clé')
                    ->valueLabel('Valeur')
                    ->columnSpanFull(),
            ]);
    }
}
