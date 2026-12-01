<?php

namespace App\Filament\Resources\Comments\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class CommentForm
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

                Select::make('user_id')
                    ->label('Utilisateur')
                    ->relationship('user', 'username')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->default(fn () => auth()->id()),

                Select::make('parent_id')
                    ->label('Réponse à')
                    ->relationship('parent', 'id')
                    ->searchable()
                    ->nullable(),

                Textarea::make('contenu')
                    ->label('Contenu')
                    ->required()
                    ->rows(4)
                    ->maxLength(2000)
                    ->columnSpanFull(),
            ]);
    }
}
