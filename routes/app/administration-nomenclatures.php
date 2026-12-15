<?php

use App\Http\Controllers\Administration\Nomenclatures\Categories;
use App\Http\Controllers\Administration\Nomenclatures\EventTypes;
use App\Http\Controllers\Administration\Nomenclatures\Index;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:view categories'])
    ->prefix('administration/nomenclatures')
    ->as('administration.nomenclatures.')
    ->group(function () {
        Route::get('', Index::class)->name('index');

        Route::post('categories', Categories\Store::class)->middleware('can:create category')->name('categories.store');
        Route::put('categories/{category}', Categories\Update::class)->middleware('can:edit category')->name('categories.update');
        Route::delete('categories/{category}', Categories\Destroy::class)->middleware('can:delete category')->name('categories.destroy');

        Route::post('event-types', EventTypes\Store::class)->middleware('can:create category')->name('event-types.store');
        Route::put('event-types/{eventType}', EventTypes\Update::class)->middleware('can:edit category')->name('event-types.update');
        Route::delete('event-types/{eventType}', EventTypes\Destroy::class)->middleware('can:delete category')->name('event-types.destroy');
    });
