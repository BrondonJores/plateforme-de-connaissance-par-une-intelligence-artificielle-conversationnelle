<?php

namespace App\Filament\Resources\ForumTopics\Tables;

use App\Models\ForumTopic;
use App\Services\ForumService;
use Filament\Actions\Action;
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

class ForumTopicsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                IconColumn::make('is_pinned')
                    ->label('épinglé')
                    ->boolean()
                    ->trueIcon('heroicon-o-bookmark')
                    ->falseIcon('')
                    ->trueColor('warning'),

                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(50),

                TextColumn::make('creator.username')
                    ->label('Auteur')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('category.name')
                    ->label('Catégorie')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('replies_count')
                    ->label('Réponses')
                    ->counts('replies')
                    ->sortable(),

                TextColumn::make('views_count')
                    ->label('Vues')
                    ->sortable()
                    ->numeric(),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_pinned')
                    ->label('Épinglé'),

                SelectFilter::make('category')
                    ->relationship('category', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                Action::make('pin')
                    ->label('Épingler')
                    ->icon('heroicon-o-bookmark')
                    ->action(fn (ForumTopic $record) => $record->update(['is_pinned' => !$record->is_pinned]))
                    ->color(fn (ForumTopic $record) => $record->is_pinned ? 'warning' : 'gray'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('is_pinned', 'desc')
            ->defaultSort('created_at', 'desc');
    }
}
