<?php

namespace App\Filament\Widgets;

use App\Services\Admin\HorizonRuntimeService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HorizonStatusOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '10s';

    protected int | string | array $columnSpan = 'full';

    protected ?string $heading = 'État de la queue IA';

    protected function getStats(): array
    {
        $snapshot = app(HorizonRuntimeService::class)->current();

        $isRunning = (bool) $snapshot['is_running'];
        $queues = $snapshot['queues'];
        $queueCount = count($queues);

        return [
            Stat::make('Horizon', $isRunning ? 'Actif' : 'Arrêté')
                ->description($snapshot['available']
                    ? ($isRunning
                        ? $snapshot['supervisor_count'] . ' supervisor(s) et ' . $snapshot['active_processes'] . ' worker(s) actifs'
                        : 'Aucun supervisor actif : les analyses IA resteront en attente')
                    : 'Impossible de lire l’état Horizon depuis le panneau')
                ->descriptionIcon($isRunning ? 'heroicon-m-check-circle' : 'heroicon-m-exclamation-triangle')
                ->color($isRunning ? 'success' : 'danger'),

            Stat::make('Jobs en attente', (string) $snapshot['pending_jobs'])
                ->description($snapshot['pending_jobs'] > 0
                    ? 'La queue contient encore des analyses ou traitements à exécuter'
                    : 'Aucun traitement IA en attente pour le moment')
                ->descriptionIcon('heroicon-m-queue-list')
                ->color($snapshot['pending_jobs'] > 0 ? 'warning' : 'success'),

            Stat::make('Queues surveillées', (string) $queueCount)
                ->description($queueCount > 0
                    ? 'Queues actives : ' . implode(', ', $queues)
                    : 'Aucune queue remontée par Horizon pour le moment')
                ->descriptionIcon('heroicon-m-server-stack')
                ->color($queueCount > 0 ? 'info' : 'gray'),
        ];
    }
}
