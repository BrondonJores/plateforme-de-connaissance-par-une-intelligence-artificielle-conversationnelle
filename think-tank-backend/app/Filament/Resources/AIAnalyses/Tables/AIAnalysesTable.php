<?php

namespace App\Filament\Resources\AIAnalyses\Tables;

use App\Models\AIAnalysis;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\BadgeColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AIAnalysesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('analysis_type')
                    ->label('Type')
                    ->badge()
                    ->colors([
                        'primary' => 'sentiment',
                        'success' => 'summarization',
                        'warning' => 'topic_extraction',
                        'info' => 'topic_modeling',
                        'danger' => 'similarity',
                        'secondary' => 'plagiarism',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'sentiment' => 'Sentiment',
                        'summarization' => 'Résumé',
                        'topic_extraction' => 'Mots-clés',
                        'topic_modeling' => 'Sujet',
                        'similarity' => 'Similarité',
                        'plagiarism' => 'Plagiat',
                        default => $state,
                    }),

                TextColumn::make('publication.title')
                    ->label('Publication')
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->default('-'),

                TextColumn::make('user.username')
                    ->label('Utilisateur')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('confidence_score')
                    ->label('Confiance')
                    ->suffix('%')
                    ->sortable()
                    ->color(fn ($state) => match (true) {
                        $state >= 80 => 'success',
                        $state >= 60 => 'warning',
                        default => 'danger',
                    })
                    ->weight('bold'),

                TextColumn::make('summary')
                    ->label('Résumé')
                    ->limit(50)
                    ->searchable()
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->since()
                    ->description(fn (AIAnalysis $record): string => $record->created_at->format('d/m/Y H:i')),
            ])
            ->filters([
                SelectFilter::make('analysis_type')
                    ->label('Type d\'analyse')
                    ->options([
                        'sentiment' => 'Sentiment',
                        'summarization' => 'Résumé',
                        'topic_extraction' => 'Mots-clés',
                        'topic_modeling' => 'Sujet',
                        'similarity' => 'Similarité',
                        'plagiarism' => 'Plagiat',
                    ]),

                SelectFilter::make('user')
                    ->relationship('user', 'username')
                    ->searchable()
                    ->preload(),

                Filter::make('high_confidence')
                    ->label('Haute confiance (>80%)')
                    ->query(fn ($query) => $query->where('confidence_score', '>=', 80)),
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
