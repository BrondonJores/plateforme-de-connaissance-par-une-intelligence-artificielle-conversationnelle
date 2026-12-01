<?php

namespace App\Filament\Resources\AIInsights\Tables;

use App\Models\AIInsight;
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
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class AIInsightsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('insight_type')
                    ->label('Type')
                    ->badge()
                    ->colors([
                        'success' => 'trend',
                        'info' => 'correlation',
                        'warning' => 'anomaly',
                        'danger' => 'prediction',
                        'primary' => 'recommendation',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'trend' => 'Tendance',
                        'correlation' => 'Corrélation',
                        'anomaly' => 'Anomalie',
                        'prediction' => 'Prédiction',
                        'recommendation' => 'Recommandation',
                        default => $state,
                    }),

                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(50)
                    ->weight('bold'),

                TextColumn::make('description')
                    ->label('Description')
                    ->limit(60)
                    ->searchable()
                    ->wrap()
                    ->toggleable(),

                IconColumn::make('is_validated')
                    ->label('Validé')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-badge')
                    ->falseIcon('heroicon-o-clock')
                    ->trueColor('success')
                    ->falseColor('warning'),

                TextColumn::make('related_publications')
                    ->label('Publications')
                    ->formatStateUsing(fn ($state) => is_array($state) ? count($state) . ' pub(s)' : '0 pub')
                    ->badge()
                    ->color('info')
                    ->toggleable(),

                TextColumn::make('generated_at')
                    ->label('Généré le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->since()
                    ->description(fn (AIInsight $record): string => $record->generated_at->format('d/m/Y H:i')),
            ])
            ->filters([
                SelectFilter::make('insight_type')
                    ->label('Type')
                    ->options([
                        'trend' => 'Tendance',
                        'correlation' => 'Corrélation',
                        'anomaly' => 'Anomalie',
                        'prediction' => 'Prédiction',
                        'recommendation' => 'Recommandation',
                    ]),

                TernaryFilter::make('is_validated')
                    ->label('Validé')
                    ->placeholder('Tous')
                    ->trueLabel('Validés')
                    ->falseLabel('Non validés'),

                Filter::make('recent')
                    ->label('Récents (7 jours)')
                    ->query(fn ($query) => $query->where('generated_at', '>=', now()->subDays(7))),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                Action::make('validate')
                    ->label('Valider')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->action(fn (AIInsight $record) => $record->update(['is_validated' => true]))
                    ->visible(fn (AIInsight $record) => !$record->is_validated)
                    ->requiresConfirmation(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('validate')
                        ->label('Valider')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['is_validated' => true]))
                        ->requiresConfirmation(),
                ]),
            ])
            ->defaultSort('generated_at', 'desc');
    }
}
