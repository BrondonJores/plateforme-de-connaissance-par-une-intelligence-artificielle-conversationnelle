<?php

namespace App\Filament\Resources\AITrainingData\Tables;

use App\Models\AITrainingData;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AITrainingDataTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('query')
                    ->label('Requête')
                    ->limit(50)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('expected_response')
                    ->label('Réponse attendue')
                    ->limit(50)
                    ->searchable()
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('actual_response')
                    ->label('Réponse actuelle')
                    ->limit(50)
                    ->searchable()
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('user_feedback')
                    ->label('Feedback')
                    ->badge()
                    ->colors([
                        'success' => 'positive',
                        'danger' => 'negative',
                        'secondary' => 'neutral',
                    ])
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'positive' => 'Positif',
                        'negative' => 'Négatif',
                        'neutral' => 'Neutre',
                        default => 'Aucun',
                    }),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->since()
                    ->description(fn (AITrainingData $record): string => $record->created_at->format('d/m/Y H:i')),
            ])
            ->filters([
                SelectFilter::make('user_feedback')
                    ->label('Feedback')
                    ->options([
                        'positive' => 'Positif',
                        'negative' => 'Négatif',
                        'neutral' => 'Neutre',
                    ]),

                Filter::make('recent')
                    ->label('Récents (7 jours)')
                    ->query(fn ($query) => $query->where('created_at', '>=', now()->subDays(7))),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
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
