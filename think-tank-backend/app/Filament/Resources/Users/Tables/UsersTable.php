<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('profile_picture')
                    ->label('Photo')
                    ->circular()
                    ->defaultImageUrl(url('/images/default-avatar.png')),

                TextColumn::make('username')
                    ->label('Utilisateur')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('full_name')
                    ->label('Nom complet')
                    ->searchable(['first_name', 'last_name'])
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->icon('heroicon-o-envelope'),

                TextColumn::make('roles.name')
                    ->label('Rôles')
                    ->badge()
                    ->separator(',')
                    ->colors([
                        'danger' => 'admin',
                        'warning' => 'moderator',
                        'success' => 'member',
                        'secondary' => 'guest',
                    ]),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                        'danger' => 'suspended',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Actif',
                        'inactive' => 'Inactif',
                        'suspended' => 'Suspendu',
                        default => $state,
                    }),

                TextColumn::make('created_at')
                    ->label('Inscrit le')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->since()
                    ->description(fn ($record) => $record->created_at->format('d/m/Y')),
            ])
            ->filters([
                SelectFilter::make('roles')
                    ->relationship('roles', 'name')
                    ->label('Rôle')
                    ->multiple()
                    ->preload(),

                SelectFilter::make('status')
                    ->options([
                        'active' => 'Actif',
                        'inactive' => 'Inactif',
                        'suspended' => 'Suspendu',
                    ]),

                Filter::make('has_permissions')
                    ->label('Avec permissions directes')
                    ->query(fn ($query) => $query->has('permissions')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),

                Action::make('manage_permissions')
                    ->label('Gérer permissions')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->form([
                        CheckboxList::make('permissions')
                            ->label('Permissions')
                            ->relationship('permissions', 'name')
                            ->columns(3)
                            ->searchable()
                            ->bulkToggleable(),
                    ])
                    ->action(function (User $record, array $data) {
                        $record->syncPermissions($data['permissions']);

                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title('Permissions mises à jour')
                            ->body("Les permissions de {$record->username} ont été mises à jour.")
                            ->send();
                    })
                    ->modalWidth('3xl'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),

                    BulkAction::make('assign_role')
                        ->label('Assigner un rôle')
                        ->icon('heroicon-o-user-group')
                        ->color('success')
                        ->schema([
                            Select::make('role')
                                ->label('Rôle à assigner')
                                ->options(Role::all()->pluck('name', 'name'))
                                ->required(),
                        ])
                        ->action(function ($records, array $data) {
                            $records->each->assignRole($data['role']);

                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title('Rôle assigné')
                                ->body(count($records) . " utilisateur(s) ont reçu le rôle '{$data['role']}'.")
                                ->send();
                        })
                        ->requiresConfirmation(),

                    BulkAction::make('remove_role')
                        ->label('Retirer un rôle')
                        ->icon('heroicon-o-user-minus')
                        ->color('danger')
                        ->form([
                            Select::make('role')
                                ->label('Rôle à retirer')
                                ->options(Role::all()->pluck('name', 'name'))
                                ->required(),
                        ])
                        ->action(function ($records, array $data) {
                            $records->each->removeRole($data['role']);

                            \Filament\Notifications\Notification::make()
                                ->success()
                                ->title('Rôle retiré')
                                ->body(count($records) . " utilisateur(s) ont perdu le rôle '{$data['role']}'.")
                                ->send();
                        })
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
