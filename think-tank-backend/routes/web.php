<?php

use App\Http\Controllers\AIStreamController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    Route::post('/ai/stream', [AIStreamController::class, 'stream'])
        ->middleware(['throttle:ai-stream', 'permission:use ai assistant'])
        ->name('ai.stream');
});