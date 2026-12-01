<?php

namespace App\Filament\Pages;

use App\Settings\GeneralSettings;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Artisan;

class SiteSettings extends SettingsPage
{
    protected static string $settings = GeneralSettings::class;

    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Paramètres généraux';

    protected static string|null|\UnitEnum $navigationGroup = 'Système';

    protected static ?int $navigationSort = 99;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Informations générales')
                    ->description('Paramètres de base du site')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('site_name')
                                    ->label('Nom du site')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Think Tank'),

                                FileUpload::make('site_logo')
                                    ->label('Logo du site')
                                    ->image()
                                    ->directory('settings/logos')
                                    ->disk('public') // Assure-toi que ton disk 'public' existe dans config/filesystems.php
                                    ->imageEditor()
                                    ->maxSize(2048)
                                    ->imagePreviewHeight('120')
                                    ->panelLayout('compact')
                                    ->dehydrated(fn ($state): bool => filled($state))
                                    ->dehydrateStateUsing(fn ($state): ?string => is_array($state) ? ($state['path'] ?? null) : $state),
                            ]),

                        Textarea::make('site_description')
                            ->label('Description du site')
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Plateforme de recherche scientifique'),
                    ])
                    ->columns(1),

                Section::make('Fonctionnalités')
                    ->description('Activer ou désactiver certaines options')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Toggle::make('enable_ai')
                                    ->label('Activer l\'IA')
                                    ->helperText('Active les fonctionnalités d\'intelligence artificielle'),

                                Toggle::make('enable_notifications')
                                    ->label('Activer les notifications')
                                    ->helperText('Active le système de notifications'),

                                Toggle::make('analytics_enabled')
                                    ->label('Activer les analytics')
                                    ->helperText('Active le suivi des statistiques'),

                                TextInput::make('max_upload_size')
                                    ->label('Taille max upload (Mo)')
                                    ->numeric()
                                    ->minValue(1)
                                    ->maxValue(100)
                                    ->suffix('Mo')
                                    ->helperText('Taille maximale des fichiers uploadés'),
                            ]),
                    ])
                    ->columns(1),

                Section::make('Mode maintenance')
                    ->description('Restreint l\'accès au site aux administrateurs uniquement')
                    ->schema([
                        Toggle::make('maintenance_mode')
                            ->label('Activer le mode maintenance')
                            ->helperText('Seuls les admins pourront accéder au site quand c\'est activé')
                            ->live()
                            ->afterStateUpdated(function ($state) {
                                if ($state) {
                                    Notification::make()
                                        ->warning()
                                        ->title('Attention !')
                                        ->body('Mode maintenance activé. Le site est maintenant restreint aux administrateurs.')
                                        ->send();
                                }
                            }),
                    ])
                    ->columns(1),
            ]);
    }

    protected function afterSave(): void
    {
        /** @var GeneralSettings $settings */
        $settings = app(GeneralSettings::class);

        // Gestion du mode maintenance
        if ($settings->maintenance_mode) {
            Artisan::call('down', ['--secret' => 'admin-access']);
            Notification::make()
                ->warning()
                ->title('Mode maintenance activé')
                ->body('Le site est maintenant en maintenance.')
                ->send();
        } else {
            Artisan::call('up');
            Notification::make()
                ->success()
                ->title('Mode maintenance désactivé')
                ->send();
        }

        // Message de succès global
        Notification::make()
            ->success()
            ->title('Paramètres sauvegardés')
            ->body('Les modifications ont été appliquées avec succès.')
            ->send();
    }

    // Optionnel : restreindre l'accès avec Spatie permissions (si tu veux)
    // public static function canAccess(): bool
    // {
    //     return auth()->user()->can('edit settings'); // ou hasPermissionTo()
    // }
}
