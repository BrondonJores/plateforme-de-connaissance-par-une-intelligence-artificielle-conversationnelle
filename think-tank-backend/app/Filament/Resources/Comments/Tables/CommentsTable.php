<?php

namespace App\Filament\Resources\Comments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CommentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.username')
                    ->label('Auteur')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('publication.title')
                    ->label('Publication')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('contenu')
                    ->label('Contenu')
                    ->limit(50)
                    ->searchable(),

                IconColumn::make('parent_id')
                    ->label('Réponse')
                    ->boolean()
                    ->trueIcon('heroicon-o-arrow-uturn-left')
                    ->falseIcon('heroicon-o-chat-bubble-left'),

                TextColumn::make('replies_count')
                    ->label('Réponses')
                    ->counts('replies')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('publication')
                    ->relationship('publication', 'title'),

                SelectFilter::make('user')
                    ->relationship('user', 'username'),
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
