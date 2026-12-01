<?php

namespace App\Filament\Resources\ForumReplies\Tables;

use App\Contracts\AI\ContentAssistantServiceContract;
use App\Models\ForumReply;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ForumRepliesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('topic.title')
                    ->label('Topic')
                    ->searchable()
                    ->sortable()
                    ->limit(40)
                    ->tooltip(fn (ForumReply $record): string => $record->topic->title),

                TextColumn::make('user.username')
                    ->label('Auteur')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('content')
                    ->label('Contenu')
                    ->limit(60)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('created_at')
                    ->label('Posté le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->since()
                    ->description(fn (ForumReply $record): string => $record->created_at->format('d/m/Y H:i')),
            ])
            ->filters([
                SelectFilter::make('topic')
                    ->relationship('topic', 'title')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('user')
                    ->relationship('user', 'username')
                    ->searchable()
                    ->preload(),

                Filter::make('recent')
                    ->label('Récentes (7 jours)')
                    ->query(fn ($query) => $query->where('created_at', '>=', now()->subDays(7))),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('suggest_reply')
                    ->label('Suggérer une réponse IA')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->modalHeading('Réponse suggérée par l’IA')
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer')
                    ->modalContent(function (ForumReply $record) {
                        $topic = $record->topic()->with(['creator', 'replies.user'])->first();

                        if ($topic === null) {
                            return view('filament.pages.no-analysis', [
                                'title' => 'Topic introuvable',
                                'description' => 'Impossible de charger le topic associé à cette réponse.',
                            ]);
                        }

                        $reply = app(ContentAssistantServiceContract::class)->suggestForumReply($topic);

                        if ($reply === null) {
                            return view('filament.pages.no-analysis', [
                                'title' => 'Suggestion indisponible',
                                'description' => 'L’IA n’a pas pu proposer de réponse exploitable pour ce topic.',
                            ]);
                        }

                        return view('filament.pages.suggested-reply', [
                            'topic' => $topic,
                            'reply' => $reply,
                        ]);
                    })
                    ->visible(fn (): bool => app(ContentAssistantServiceContract::class)->isEnabled()),
                Action::make('summarize_topic')
                    ->label('Résumer la discussion')
                    ->icon('heroicon-o-document-text')
                    ->modalHeading('Résumé de la discussion')
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer')
                    ->modalContent(function (ForumReply $record) {
                        $topic = $record->topic()->with(['creator', 'replies.user'])->first();

                        if ($topic === null) {
                            return view('filament.pages.no-analysis', [
                                'title' => 'Topic introuvable',
                                'description' => 'Impossible de charger la discussion à résumer.',
                            ]);
                        }

                        $summary = app(ContentAssistantServiceContract::class)->summarizeForumTopic($topic);

                        if ($summary === null) {
                            return view('filament.pages.no-analysis', [
                                'title' => 'Résumé indisponible',
                                'description' => 'L’IA n’a pas pu produire de résumé pour cette discussion.',
                            ]);
                        }

                        return view('filament.pages.forum-summary', [
                            'topic' => $topic,
                            'summary' => $summary,
                        ]);
                    })
                    ->visible(fn (): bool => app(ContentAssistantServiceContract::class)->isEnabled()),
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
