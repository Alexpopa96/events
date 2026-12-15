<?php

use App\Http\Controllers\Administration\Listings\Approve;
use App\Http\Controllers\Administration\Listings\Index;
use App\Http\Controllers\Administration\Listings\Reject;
use App\Http\Controllers\Administration\Listings\Show;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:moderate listings'])
    ->prefix('administration/listings')
    ->as('administration.listings.')
    ->group(function () {
        Route::get('', Index::class)->name('index');
        Route::get('{listing}', Show::class)->name('show');
        Route::post('{listing}/approve', Approve::class)->name('approve');
        Route::post('{listing}/reject', Reject::class)->name('reject');
    });
