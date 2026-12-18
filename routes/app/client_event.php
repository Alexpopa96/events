<?php

use App\Http\Controllers\ClientEvents\Edit;
use App\Http\Controllers\ClientEvents\EventsController;
use App\Http\Controllers\ClientEvents\Update;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'can:submit quote request'])->prefix('contul-meu/evenimentul-meu')->as('my-event.')->group(function () {
    Route::get('', Edit::class)->name('edit');
    Route::put('', Update::class)->middleware('throttle:60,1')->name('update');
});

Route::middleware(['web', 'auth', 'can:submit quote request', 'throttle:60,1'])->prefix('contul-meu/evenimente')->as('events.')->controller(EventsController::class)->group(function () {
    Route::post('', 'store')->name('store');
    Route::post('{event}/activ', 'select')->name('select');
    Route::delete('{event}', 'destroy')->name('destroy');
});
