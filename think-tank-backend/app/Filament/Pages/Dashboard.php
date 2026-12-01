<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string|null|\BackedEnum $navigationIcon = 'heroicon-o-home';

    protected static ?string $title = 'Tableau de bord';


    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.dashboard';


    public function getHeaderWidgetsColumns(): int|array
    {
        return 12;
    }
}
