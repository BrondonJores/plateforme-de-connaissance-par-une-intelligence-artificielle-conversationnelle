<?php

namespace App\Filament\Resources\PollVotes\Tables;

use App\Models\PollVote;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PollVotesTable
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

                TextColumn::make('option.option_text')
                    ->label('Option choisie')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('user.username')
                    ->label('Utilisateur')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('voted_at')
                    ->label('Voté le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->since()
                    ->description(fn (PollVote $record): string => $record->voted_at->format('d/m/Y H:i')),
            ])
            ->filters([
                SelectFilter::make('poll')
                    ->relationship('poll', 'title')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('user')
                    ->relationship('user', 'username')
                    ->searchable()
                    ->preload(),

                Filter::make('recent')
                    ->label('Récents (7 jours)')
                    ->query(fn ($query) => $query->where('voted_at', '>=', now()->subDays(7))),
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
            ->defaultSort('voted_at', 'desc');
    }
}
