<?php

use App\Http\Controllers\Administration\Settings;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:manage platform settings'])
    ->prefix('administration')
    ->as('administration.')
    ->group(function () {
        Route::get('settings', Settings\Edit::class)->name('settings.edit');
        Route::put('settings', Settings\Update::class)->name('settings.update');
    });
