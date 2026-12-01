<?php

use App\Console\Commands\TestCommand;
use Illuminate\Console\Application as ArtisanApplication;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

ArtisanApplication::starting(function (ArtisanApplication $artisan): void {
    $artisan->resolveCommands([
        TestCommand::class,
    ]);
});

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');