<?php

namespace App\Filament\Resources\Notifications\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class NotificationForm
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
                    ->preload(),

                Select::make('type')
                    ->label('Type')
                    ->options([
                        'comment' => 'Commentaire',
                        'mention' => 'Mention',
                        'event_reminder' => 'Rappel événement',
                        'new_publication' => 'Nouvelle publication',
                        'project_update' => 'Mise à jour projet',
                    ])
                    ->required(),

                TextInput::make('title')
                    ->label('Titre')
                    ->required()
                    ->maxLength(255),

                Textarea::make('message')
                    ->label('Message')
                    ->rows(3)
                    ->maxLength(1000)
                    ->columnSpanFull(),

                TextInput::make('related_url')
                    ->label('URL liée')
                    ->maxLength(255)
                    ->url(),

                Toggle::make('is_read')
                    ->label('Lu')
                    ->default(false),
            ]);
    }
}
