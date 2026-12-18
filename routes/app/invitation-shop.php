<?php

use App\Http\Controllers\Administration\InvitationShop\DesignController;
use App\Http\Controllers\Administration\InvitationShop\OrderController;
use App\Http\Controllers\Invitations\CatalogController;
use App\Http\Controllers\Invitations\MyInvitationController;
use App\Http\Controllers\Invitations\PublicInvitationController;
use App\Http\Middleware\KeepStaffOutOfClientPages;
use Illuminate\Support\Facades\Route;

// Public: the shared link of a paid invitation.
Route::middleware('web')->prefix('i/{token}')->controller(PublicInvitationController::class)->group(function () {
    Route::get('', 'show')->middleware('throttle:120,1,public-invitation')->name('invitation.public');
    Route::post('', 'respond')->middleware('throttle:30,1,public-rsvp')->name('invitation.public.respond');
});

// Outside the group below: staff preview the designs they sell too.
Route::middleware('web')->get('invitatii-digitale/{design:slug}/previzualizare', [CatalogController::class, 'preview'])->name('shop.preview');

Route::middleware(['web', KeepStaffOutOfClientPages::class])->group(function () {
    Route::controller(CatalogController::class)->prefix('invitatii-digitale')->as('shop.')->group(function () {
        Route::get('', 'index')->name('index');
        Route::get('{design:slug}', 'show')->name('show');
        Route::get('{design:slug}/continua', 'resume')->middleware('auth')->name('resume');
    });

    Route::middleware(['auth', 'can:submit quote request'])->controller(MyInvitationController::class)->group(function () {
        Route::post('invitatii-digitale/{design:slug}', 'store')->middleware('throttle:30,1,invitation-save')->name('shop.save');

        Route::prefix('contul-meu/invitatia-mea')->as('my-invitation.')->group(function () {
            Route::get('', 'show')->name('show');
            Route::post('comanda', 'order')->middleware(['throttle:10,1,invitation-order', 'email.verified'])->name('order');
            Route::delete('comanda', 'cancel')->name('cancel');
            Route::get('factura', 'invoice')->name('invoice');
        });
    });
});

Route::middleware(['web', 'auth', 'can:manage platform settings'])
    ->prefix('administration/invitatii')
    ->as('administration.invitation-shop.')
    ->group(function () {
        Route::controller(DesignController::class)->group(function () {
            Route::get('', 'index')->name('index');
            Route::post('', 'store')->name('store');
            Route::put('{design}', 'update')->name('update');
            Route::delete('{design}', 'destroy')->name('destroy');
        });

        Route::controller(OrderController::class)->prefix('comenzi/{invitationOrder}')->group(function () {
            Route::post('confirma', 'confirm')->name('confirm');
            Route::post('respinge', 'reject')->name('reject');
        });
    });
