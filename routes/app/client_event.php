<?php

use App\Http\Controllers\ClientEvents\Edit;
use App\Http\Controllers\ClientEvents\Update;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'can:submit quote request'])->prefix('contul-meu/evenimentul-meu')->as('my-event.')->group(function () {
    Route::get('', Edit::class)->name('edit');
    Route::put('', Update::class)->middleware('throttle:60,1')->name('update');
});
