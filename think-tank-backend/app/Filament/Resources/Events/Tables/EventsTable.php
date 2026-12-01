<?php

namespace App\Filament\Resources\Events\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Titre')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                TextColumn::make('event_type')
                    ->label('Type')
                    ->badge()
                    ->colors([
                        'primary' => 'conference',
                        'success' => 'workshop',
                        'warning' => 'debate',
                        'info' => 'webinar',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'conference' => 'Conférence',
                        'workshop' => 'Workshop',
                        'debate' => 'Débat',
                        'webinar' => 'Webinaire',
                    }),

                TextColumn::make('organizer.full_name')
                    ->label('Organisateur')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('start_datetime')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('participants_count')
                    ->label('Participants')
                    ->counts('participants')
                    ->sortable(),

                IconColumn::make('is_full')
                    ->label('Complet')
                    ->boolean()
                    ->trueIcon('heroicon-o-x-circle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),
            ])
            ->filters([
                SelectFilter::make('event_type')
                    ->options([
                        'conference' => 'Conférence',
                        'workshop' => 'Workshop',
                        'debate' => 'Débat',
                        'webinar' => 'Webinaire',
                    ]),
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
            ->defaultSort('start_datetime', 'desc');
    }
}
