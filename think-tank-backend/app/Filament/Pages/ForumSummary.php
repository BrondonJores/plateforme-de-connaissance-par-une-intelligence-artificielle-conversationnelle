<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class ForumSummary extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.forum-summary';
}
