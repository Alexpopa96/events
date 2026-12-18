<?php

use App\Http\Controllers\Planning\AssistantController;
use App\Http\Controllers\Planning\BudgetController;
use App\Http\Controllers\Planning\ChecklistController;
use App\Http\Controllers\Planning\CompareController;
use App\Http\Controllers\Planning\GuestController;
use App\Http\Controllers\Planning\Plus\AlbumController;
use App\Http\Controllers\Planning\Plus\ExportController;
use App\Http\Controllers\Planning\Plus\GuestAlbumController;
use App\Http\Controllers\Planning\Plus\MenuController;
use App\Http\Controllers\Planning\Plus\OverviewController;
use App\Http\Controllers\Planning\Plus\TableController;
use App\Http\Controllers\Planning\RsvpController;
use App\Http\Controllers\Planning\TeamController;
use App\Http\Middleware\KeepStaffOutOfClientPages;
use Illuminate\Support\Facades\Route;

// Public: the link a guest receives.
Route::middleware('web')->prefix('invitatie')->as('invitation.')->group(function () {
    Route::get('{guest:token}', [RsvpController::class, 'show'])->middleware('throttle:60,1')->name('show');
    Route::post('{guest:token}', [RsvpController::class, 'respond'])->middleware('throttle:20,1')->name('respond');
});

// Public: the page behind the album's QR code. Guests at the venue often share one address.
Route::middleware('web')->prefix('album/{token}')->as('album.')->controller(GuestAlbumController::class)->group(function () {
    Route::get('', 'show')->middleware('throttle:120,1,album-page')->name('show');
    Route::post('', 'store')->middleware('throttle:300,1,album-upload')->name('store');
    Route::get('foto/{photo}', 'photo')->name('photo');
});

// Outside the throttled group: a gallery asks for dozens of pictures at once.
Route::middleware(['web', 'auth', 'can:submit quote request'])
    ->get('contul-meu/organizare/plus/album/foto/{photo}', [AlbumController::class, 'photo'])
    ->name('planning.album.photo');

Route::middleware(['web', KeepStaffOutOfClientPages::class, 'auth', 'can:submit quote request'])->group(function () {
    Route::get('contul-meu/cererile-mele/{quoteRequest}/compara', CompareController::class)->name('quote-requests.compare');

    Route::prefix('contul-meu/organizare')->as('planning.')->middleware('throttle:120,1')->group(function () {
        Route::controller(ChecklistController::class)->group(function () {
            Route::get('', 'index')->name('checklist');
            Route::post('sarcini', 'store')->name('tasks.store');
            Route::patch('sarcini/{task}', 'update')->name('tasks.update');
            Route::delete('sarcini/{task}', 'destroy')->name('tasks.destroy');
        });

        Route::controller(AssistantController::class)->prefix('asistent')->group(function () {
            Route::get('', 'index')->name('assistant');
            Route::post('', 'send')->middleware('throttle:10,1,assistant')->name('assistant.send');
            Route::delete('', 'clear')->name('assistant.clear');
        });

        Route::controller(BudgetController::class)->prefix('buget')->group(function () {
            Route::get('', 'index')->name('budget');
            Route::put('', 'total')->name('budget.total');
            Route::post('cheltuieli', 'store')->name('expenses.store');
            Route::put('cheltuieli/{expense}', 'update')->name('expenses.update');
            Route::delete('cheltuieli/{expense}', 'destroy')->name('expenses.destroy');
        });

        Route::controller(GuestController::class)->prefix('invitati')->group(function () {
            Route::get('', 'index')->name('guests');
            Route::put('invitatie', 'invitation')->name('invitation');
            Route::post('', 'store')->name('guests.store');
            Route::put('{guest}', 'update')->name('guests.update');
            Route::delete('{guest}', 'destroy')->name('guests.destroy');
        });

        Route::prefix('plus')->group(function () {
            Route::controller(OverviewController::class)->group(function () {
                Route::get('', 'index')->name('plus');
                Route::post('', 'buy')->middleware(['throttle:10,1,plus-buy', 'email.verified'])->name('plus.buy');
                Route::delete('', 'cancel')->name('plus.cancel');
                Route::get('factura', 'invoice')->name('plus.invoice');
            });

            Route::controller(TableController::class)->prefix('mese')->group(function () {
                Route::get('', 'index')->name('tables');
                Route::post('', 'store')->name('tables.store');
                Route::put('{table}', 'update')->name('tables.update');
                Route::delete('{table}', 'destroy')->name('tables.destroy');
                Route::patch('invitat/{guest}', 'seat')->name('tables.seat');
            });

            Route::controller(MenuController::class)->prefix('meniu')->group(function () {
                Route::get('', 'index')->name('menu');
                Route::put('', 'options')->name('menu.options');
                Route::put('invitat/{guest}', 'guest')->name('menu.guest');
            });

            Route::controller(ExportController::class)->prefix('export')->group(function () {
                Route::get('excel', 'excel')->name('export.excel');
                Route::get('pdf', 'pdf')->name('export.pdf');
            });

            Route::controller(AlbumController::class)->prefix('album')->group(function () {
                Route::get('', 'index')->name('album');
                Route::post('', 'store')->name('album.store');
                Route::put('', 'settings')->name('album.settings');
                Route::post('link-nou', 'reset')->name('album.reset');
                Route::get('descarca', 'download')->name('album.download');
                Route::delete('{photo}', 'destroy')->name('album.destroy');
            });
        });

        Route::controller(TeamController::class)->prefix('echipa')->group(function () {
            Route::get('', 'index')->name('team');
            Route::post('', 'store')->middleware(['throttle:5,1', 'email.verified'])->name('team.store');
            Route::post('{member}/accepta', 'accept')->name('team.accept');
            Route::delete('{member}', 'destroy')->name('team.destroy');
        });
    });
});
