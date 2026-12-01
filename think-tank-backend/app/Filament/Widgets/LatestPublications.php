<?php

namespace App\Filament\Widgets;

use App\Models\Publication;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;


class LatestPublications extends TableWidget
{
    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Publication::query()
                    ->with(['author', 'category'])
                    ->latest()
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('title')
                    ->label('Titre')
                    ->limit(50)
                    ->searchable(),

                TextColumn::make('author.username')
                    ->label('Auteur')
                    ->searchable(),

                TextColumn::make('status')
                    ->label('Statut')
                    ->badge()
                    ->colors([
                        'warning' => 'draft',
                        'info' => 'under_review',
                        'success' => 'published',
                    ]),

                TextColumn::make('views_count')
                    ->label('Vues')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('Voir')
                    ->url(fn (Publication $record): string => route('filament.admin.resources.publications.view', $record))
                    ->icon('heroicon-m-eye'),
            ])
            ->paginated(false);
    }

    protected function getTableHeading(): string
    {
        return 'Dernières publications';
    }
}
