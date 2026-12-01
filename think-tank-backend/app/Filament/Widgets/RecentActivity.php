<?php

namespace App\Filament\Widgets;

use App\Models\UserActivityLog;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;


class RecentActivity extends TableWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                UserActivityLog::query()
                    ->with('user')
                    ->latest()
                    ->limit(10)
            )
            ->columns([
                TextColumn::make('user.username')
                    ->label('Utilisateur')
                    ->searchable(),

                TextColumn::make('action_type')
                    ->label('Action')
                    ->badge()
                    ->colors([
                        'primary' => ['view'],
                        'success' => ['login', 'create'],
                        'warning' => ['update', 'upload'],
                        'danger' => ['logout', 'delete'],
                        'info' => ['download', 'share', 'comment', 'vote'],
                    ]),

                TextColumn::make('target_type')
                    ->label('Cible')
                    ->formatStateUsing(fn (?string $state): string =>
                    str_replace('App\\Models\\', '', $state ?? '')
                    ),

                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->paginated(false);
    }

    protected function getTableHeading(): string
    {
        return 'Activité récente';
    }
}
