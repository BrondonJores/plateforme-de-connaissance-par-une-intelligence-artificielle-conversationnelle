<?php

namespace App\Filament\Resources\UserActivityLogs\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

class UserActivityLogForm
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

                Select::make('action_type')
                    ->label('Type d\'action')
                    ->options([
                        'login' => 'Connexion',
                        'logout' => 'Déconnexion',
                        'create' => 'Création',
                        'update' => 'Modification',
                        'delete' => 'Suppression',
                        'view' => 'Consultation',
                        'download' => 'Téléchargement',
                        'upload' => 'Upload',
                        'share' => 'Partage',
                        'comment' => 'Commentaire',
                        'vote' => 'Vote',
                    ])
                    ->required(),

                Grid::make(2)
                    ->schema([
                        TextInput::make('target_type')
                            ->label('Type de cible')
                            ->maxLength(100)
                            ->placeholder('Publication, User, Event...'),

                        TextInput::make('target_id')
                            ->label('ID de la cible')
                            ->numeric(),
                    ]),

                Grid::make(2)
                    ->schema([
                        TextInput::make('ip_address')
                            ->label('Adresse IP')
                            ->maxLength(45),

                        TextInput::make('user_agent')
                            ->label('User Agent')
                            ->maxLength(255),
                    ]),
            ]);
    }
}
