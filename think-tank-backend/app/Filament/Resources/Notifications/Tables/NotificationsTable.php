<?php

namespace App\Filament\Resources\Notifications\Tables;

use App\Models\Notification;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class NotificationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('is_read')
                    ->label('Lu')
                    ->boolean()
                    ->trueIcon('heroicon-o-envelope-open')
                    ->falseIcon('heroicon-o-envelope')
                    ->trueColor('secondary')
                    ->falseColor('primary'),

                TextColumn::make('user.username')
                    ->label('Utilisateur')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('type')
                    ->label('Type')
                    ->badge()
                    ->colors([
                        'primary' => 'comment',
                        'info' => 'mention',
                        'warning' => 'event_reminder',
                        'success' => 'new_publication',
                        'danger' => 'project_update',
                    ]),

                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->limit(50),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_read')
                    ->label('Lu'),

                SelectFilter::make('type')
                    ->options([
                        'comment' => 'Commentaire',
                        'mention' => 'Mention',
                        'event_reminder' => 'Rappel événement',
                        'new_publication' => 'Nouvelle publication',
                        'project_update' => 'Mise à jour projet',
                    ]),

                SelectFilter::make('user')
                    ->relationship('user', 'username'),
            ])
            ->recordActions([
                Action::make('mark_read')
                    ->label('Marquer lu')
                    ->icon('heroicon-o-check')
                    ->action(fn (Notification $record) => $record->update(['is_read' => true]))
                    ->hidden(fn (Notification $record) => $record->is_read),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('mark_all_read')
                        ->label('Marquer tout comme lu')
                        ->icon('heroicon-o-check-circle')
                        ->action(fn ($records) => $records->each->update(['is_read' => true])),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
