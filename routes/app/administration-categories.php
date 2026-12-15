<?php

use App\Http\Controllers\Administration\Categories\Approve;
use App\Http\Controllers\Administration\Categories\Reject;
use App\Http\Controllers\Administration\EventTypes\Approve as EventTypeApprove;
use App\Http\Controllers\Administration\EventTypes\Reject as EventTypeReject;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:create category'])
    ->prefix('administration/categories')
    ->as('administration.categories.')
    ->group(function () {
        // Proposals are decided in Nomenclatoare; older notifications still link here.
        Route::redirect('', '/administration/nomenclatures');
        Route::post('{category}/approve', Approve::class)->name('approve');
        Route::post('{category}/reject', Reject::class)->name('reject');
    });

Route::middleware(['auth', 'can:create category'])
    ->prefix('administration/event-types')
    ->as('administration.event-types.')
    ->group(function () {
        Route::post('{eventType}/approve', EventTypeApprove::class)->name('approve');
        Route::post('{eventType}/reject', EventTypeReject::class)->name('reject');
    });
