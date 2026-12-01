<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class SuggestedReply extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.suggested-reply';
}
