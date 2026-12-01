<?php

namespace App\Filament\Widgets;

use App\Models\Event;
use App\Models\Publication;
use App\Models\ResearchProject;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make('Utilisateurs', User::count())
                ->description('Membres inscrits')
                ->descriptionIcon('heroicon-m-users')
                ->color('success')
                ->chart([7, 12, 15, 18, 22, 25, User::count()]),

            Stat::make('Publications', Publication::count())
                ->description(Publication::where('status', 'published')->count() . ' publiées')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('primary')
                ->chart([7, 12, 15, 18, 22, 25, Publication::count()]),

            Stat::make('Événements', Event::count())
                ->description(Event::where('start_datetime', '>', now())->count() . ' à venir')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('warning')
                ->chart([7, 12, 15, 18, 22, 25, Event::count()]),

            Stat::make('Projets', ResearchProject::count())
                ->description(ResearchProject::where('status', 'active')->count() . ' actifs')
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('info')
                ->chart([7, 12, 15, 18, 22, 25, ResearchProject::count()]),
        ];
    }
}
