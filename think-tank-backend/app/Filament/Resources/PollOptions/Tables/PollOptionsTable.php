<?php

namespace App\Filament\Resources\PollOptions\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PollOptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('poll.title')
                    ->label('Sondage')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('option_text')
                    ->label('Option')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('votes_count')
                    ->label('Votes')
                    ->sortable()
                    ->alignCenter()
                    ->badge()
                    ->color('success'),

                TextColumn::make('percentage')
                    ->label('Pourcentage')
                    ->suffix('%')
                    ->alignCenter()
                    ->color('info')
                    ->weight('bold'),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('poll')
                    ->relationship('poll', 'title')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('votes_count', 'desc');
    }
}
