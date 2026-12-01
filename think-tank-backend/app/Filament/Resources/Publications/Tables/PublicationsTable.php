<?php

namespace App\Filament\Resources\Publications\Tables;

use App\Contracts\AI\ContentAssistantServiceContract;
use App\Contracts\AI\PublicationAnalysisServiceContract;
use App\Jobs\GenerateAIAnalysis;
use App\Models\Publication;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class PublicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_image')
                    ->label('Image')
                    ->circular()
                    ->defaultImageUrl(url('/images/placeholder.png')),

                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                TextColumn::make('author.full_name')
                    ->label('Auteur')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Catégorie')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Statut')
                    ->colors([
                        'warning' => 'draft',
                        'info' => 'under_review',
                        'success' => 'published',
                        'danger' => 'archived',
                    ])
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Brouillon',
                        'under_review' => 'En révision',
                        'published' => 'Publié',
                        'archived' => 'Archivé',
                    }),

                TextColumn::make('views_count')
                    ->label('Vues')
                    ->sortable()
                    ->numeric(),

                TextColumn::make('publish_date')
                    ->label('Publié le')
                    ->dateTime('d/m/Y')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Statut')
                    ->options([
                        'draft' => 'Brouillon',
                        'under_review' => 'En révision',
                        'published' => 'Publié',
                        'archived' => 'Archivé',
                    ]),

                SelectFilter::make('category')
                    ->label('Catégorie')
                    ->relationship('category', 'name'),

                SelectFilter::make('author')
                    ->label('Auteur')
                    ->relationship('author', 'username'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('analyze_ai')
                    ->label('Analyser avec IA')
                    ->icon('heroicon-o-sparkles')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Analyser avec l’IA')
                    ->modalDescription('Génère un résumé, des mots-clés, une analyse de sentiment et des suggestions de tags pour cette publication.')
                    ->action(function (Publication $record): void {
                        GenerateAIAnalysis::dispatch($record, auth()->id());

                        Notification::make()
                            ->title('Analyse IA lancée')
                            ->body('La publication est en cours d’analyse. Les résultats seront disponibles dans quelques instants.')
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Publication $record): bool => app(PublicationAnalysisServiceContract::class)->isEnabled() && $record->status !== 'draft'),
                Action::make('improve_text')
                    ->label('Améliorer le texte')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->modalHeading('Version améliorée proposée par l’IA')
                    ->modalWidth('6xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer')
                    ->modalContent(function (Publication $record) {
                        $improvedText = app(ContentAssistantServiceContract::class)->improveText(strip_tags((string) $record->content));

                        if ($improvedText === null) {
                            return view('filament.pages.no-analysis', [
                                'title' => 'Amélioration indisponible',
                                'description' => 'L’IA n’a pas pu générer de proposition d’amélioration pour ce texte.',
                            ]);
                        }

                        return view('filament.pages.improved-text', [
                            'publication' => $record,
                            'improvedText' => $improvedText,
                        ]);
                    })
                    ->visible(fn (): bool => app(ContentAssistantServiceContract::class)->isEnabled()),
                Action::make('view_ai_analysis')
                    ->label('Voir analyse IA')
                    ->icon('heroicon-o-eye')
                    ->color('success')
                    ->modalHeading('Analyses IA')
                    ->modalWidth('6xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer')
                    ->modalContent(function (Publication $record) {
                        $analyses = $record->aiAnalyses()
                            ->latest()
                            ->limit(12)
                            ->get();

                        if ($analyses->isEmpty()) {
                            return view('filament.pages.no-analysis', [
                                'title' => 'Aucune analyse disponible',
                                'description' => 'Cette publication n’a pas encore été analysée par l’IA.',
                            ]);
                        }

                        return view('filament.pages.ai-analysis-modal', [
                            'publication' => $record->loadMissing('author'),
                            'analyses' => $analyses,
                        ]);
                    })
                    ->visible(fn (Publication $record): bool => $record->aiAnalyses()->exists()),
                Action::make('recommend_similar')
                    ->label('Publications similaires')
                    ->icon('heroicon-o-rectangle-stack')
                    ->color('gray')
                    ->modalHeading('Publications similaires recommandées')
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer')
                    ->modalContent(function (Publication $record) {
                        $assistant = app(ContentAssistantServiceContract::class);
                        $record->loadMissing(['author', 'category', 'tags']);

                        $candidates = Publication::query()
                            ->published()
                            ->with(['author', 'category', 'tags'])
                            ->where('id', '!=', $record->id)
                            ->get()
                            ->map(fn (Publication $publication): array => [
                                'id' => $publication->id,
                                'title' => $publication->title,
                                'abstract' => (string) ($publication->abstract ?? ''),
                                'category' => $publication->category?->name,
                                'tags' => $publication->tags->pluck('name')->all(),
                            ])
                            ->all();

                        $recommendedIds = $assistant->recommendPublicationIds($record, $candidates, 5);

                        $recommended = Publication::query()
                            ->with(['author', 'category', 'tags'])
                            ->whereIn('id', $recommendedIds)
                            ->get()
                            ->sortBy(fn (Publication $publication): int => array_search($publication->id, $recommendedIds, true))
                            ->values();

                        return view('filament.pages.recommendations', [
                            'publication' => $record,
                            'publications' => $recommended,
                        ]);
                    })
                    ->visible(fn (): bool => app(ContentAssistantServiceContract::class)->isEnabled()),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('publish')
                        ->label('Publier')
                        ->icon('heroicon-o-check-circle')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update([
                            'status' => 'published',
                            'publish_date' => now(),
                        ])),
                    BulkAction::make('analyze_multiple')
                        ->label('Analyser avec IA')
                        ->icon('heroicon-o-sparkles')
                        ->color('info')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            foreach ($records as $record) {
                                GenerateAIAnalysis::dispatch($record, auth()->id());
                            }

                            Notification::make()
                                ->title('Analyses IA lancées')
                                ->body($records->count() . ' publication(s) sont en cours d’analyse.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion()
                        ->visible(fn (): bool => app(PublicationAnalysisServiceContract::class)->isEnabled()),
                ]),
            ]);
    }
}
