<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informations personnelles')
                    ->schema([
                        TextInput::make('username')
                            ->label('Nom d\'utilisateur')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        TextInput::make('password')
                            ->label('Mot de passe')
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->maxLength(255),

                        Grid::make(2)
                            ->schema([
                                TextInput::make('first_name')
                                    ->label('Prénom')
                                    ->maxLength(100),

                                TextInput::make('last_name')
                                    ->label('Nom')
                                    ->maxLength(100),
                            ]),
                    ]),

                Section::make('Profil')
                    ->schema([
                        FileUpload::make('profile_picture')
                            ->label('Photo de profil')
                            ->image()
                            ->directory('avatars')
                            ->imageEditor()
                            ->circleCropper()
                            ->maxSize(2048),

                        Textarea::make('bio')
                            ->label('Biographie')
                            ->rows(3)
                            ->maxLength(1000),

                        TextInput::make('specialization')
                            ->label('Spécialisation')
                            ->maxLength(255),
                    ]),

                Section::make('Accès & Permissions')
                    ->schema([
                        Select::make('roles')
                            ->label('Rôles')
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->helperText('Sélectionnez un ou plusieurs rôles pour cet utilisateur')
                            ->columnSpanFull(),

                        Select::make('permissions')
                            ->label('Permissions directes (optionnel)')
                            ->relationship('permissions', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->helperText('Permissions spécifiques en plus des rôles')
                            ->columnSpanFull(),

                        Select::make('status')
                            ->label('Statut')
                            ->options([
                                'active' => 'Actif',
                                'inactive' => 'Inactif',
                                'suspended' => 'Suspendu',
                            ])
                            ->default('active')
                            ->required(),
                    ]),
            ]);
    }
}
