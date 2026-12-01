<?php

namespace App\Filament\Resources\AIConversations\Tables;

use App\Models\AIConversation;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AIConversationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.username')
                    ->label('Utilisateur')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('primary'),

                TextColumn::make('session_id')
                    ->label('Session')
                    ->searchable()
                    ->sortable()
                    ->limit(20)
                    ->copyable()
                    ->toggleable(),

                TextColumn::make('message')
                    ->label('Message')
                    ->limit(50)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('response')
                    ->label('Réponse')
                    ->limit(50)
                    ->searchable()
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->since()
                    ->description(fn (AIConversation $record): string => $record->created_at->format('d/m/Y H:i')),
            ])
            ->filters([
                SelectFilter::make('user')
                    ->relationship('user', 'username')
                    ->searchable()
                    ->preload(),

                Filter::make('session')
                    ->schema([
                        TextInput::make('session_id')
                            ->label('ID de session'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query->when(
                            $data['session_id'],
                            fn ($query, $sessionId) => $query->where('session_id', $sessionId)
                        );
                    }),

                Filter::make('recent')
                    ->label('Récentes (24h)')
                    ->query(fn ($query) => $query->where('created_at', '>=', now()->subDay())),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('delete_session')
                        ->label('Supprimer la session')
                        ->icon('heroicon-o-trash')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(function ($records) {
                            $sessionIds = $records->pluck('session_id')->unique();
                            AIConversation::whereIn('session_id', $sessionIds)->delete();
                        }),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
