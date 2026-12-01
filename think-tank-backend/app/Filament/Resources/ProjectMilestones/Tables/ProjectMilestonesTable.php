<?php

namespace App\Filament\Resources\ProjectMilestones\Tables;

use App\Models\ProjectMilestone;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProjectMilestonesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('project.title')
                    ->label('Projet')
                    ->searchable()
                    ->sortable()
                    ->limit(30),

                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->colors([
                        'secondary' => 'pending',
                        'warning' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'cancelled',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'En attente',
                        'in_progress' => 'En cours',
                        'completed' => 'Terminé',
                        'cancelled' => 'Annulé',
                    }),

                TextColumn::make('due_date')
                    ->label('Échéance')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (ProjectMilestone $record): string =>
                    $record->isOverdue() ? 'danger' : 'success'
                    )
                    ->weight(fn (ProjectMilestone $record): string =>
                    $record->isOverdue() ? 'bold' : 'normal'
                    ),

                IconColumn::make('is_overdue')
                    ->label('En retard')
                    ->boolean()
                    ->getStateUsing(fn (ProjectMilestone $record) => $record->isOverdue())
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('project')
                    ->relationship('project', 'title')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('status')
                    ->options([
                        'pending' => 'En attente',
                        'in_progress' => 'En cours',
                        'completed' => 'Terminé',
                        'cancelled' => 'Annulé',
                    ]),

                Filter::make('overdue')
                    ->label('En retard')
                    ->query(fn ($query) => $query->where('due_date', '<', now())
                        ->where('status', '!=', 'completed')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                Action::make('complete')
                    ->label('Marquer terminé')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->action(fn (ProjectMilestone $record) => $record->update(['status' => 'completed']))
                    ->visible(fn (ProjectMilestone $record) => $record->status !== 'completed')
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('mark_completed')
                        ->label('Marquer terminés')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'completed']))
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('due_date', 'asc');
    }
}
