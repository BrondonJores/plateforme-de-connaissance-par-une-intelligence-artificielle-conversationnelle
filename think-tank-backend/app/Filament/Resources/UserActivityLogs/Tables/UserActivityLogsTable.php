<?php

namespace App\Filament\Resources\UserActivityLogs\Tables;

use App\Models\UserActivityLog;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UserActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.username')
                    ->label('Utilisateur')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('action_type')
                    ->label('Action')
                    ->badge()
                    ->colors([
                        'success' => ['login', 'create', 'upload'],
                        'warning' => ['update', 'view'],
                        'danger' => ['logout', 'delete'],
                        'info' => ['download', 'share', 'comment', 'vote'],
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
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
                        default => $state,
                    }),

                TextColumn::make('target_type')
                    ->label('Cible')
                    ->searchable()
                    ->badge()
                    ->color('secondary')
                    ->default('-'),

                TextColumn::make('target_id')
                    ->label('ID Cible')
                    ->searchable()
                    ->alignCenter()
                    ->default('-'),

                TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable()
                    ->toggleable()
                    ->copyable(),

                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i:s')
                    ->sortable()
                    ->since()
                    ->description(fn (UserActivityLog $record): string => $record->created_at->format('d/m/Y H:i:s')),
            ])
            ->filters([
                SelectFilter::make('user')
                    ->relationship('user', 'username')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('action_type')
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
                    ]),

                Filter::make('target_type')
                    ->schema([
                        TextInput::make('target_type')
                            ->label('Type de cible'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query->when(
                            $data['target_type'],
                            fn ($query, $type) => $query->where('target_type', 'like', "%{$type}%")
                        );
                    }),

                Filter::make('date_range')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Du')
                            ->native(false),
                        DatePicker::make('until')
                            ->label('Au')
                            ->native(false),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
