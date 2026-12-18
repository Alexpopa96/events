<?php

use App\Http\Controllers\UnsubscribeReminders;
use Illuminate\Support\Facades\Route;

// Reached from the email, without signing in: the signature is what proves who it is for.
Route::middleware(['signed', 'throttle:30,1'])
    ->controller(UnsubscribeReminders::class)
    ->prefix('dezabonare/mementouri/{providerProfile:id}')
    ->as('reminders.unsubscribe')
    ->group(function () {
        Route::get('', 'show');
        Route::post('', 'store')->name('.store');
    });
