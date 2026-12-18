<?php

use App\Http\Controllers\Administration\Articles as Admin;
use App\Http\Controllers\Articles\Index;
use App\Http\Controllers\Articles\Show;
use Illuminate\Support\Facades\Route;

Route::get('ghiduri', Index::class)->name('articles.index');
Route::get('ghiduri/{article:slug}', Show::class)->name('articles.show');

Route::middleware(['auth', 'can:manage platform settings'])
    ->prefix('administration/articles')
    ->as('administration.articles.')
    ->group(function () {
        Route::get('', Admin\Index::class)->name('index');
        Route::get('create', Admin\Form::class)->name('create');
        Route::post('', Admin\Store::class)->name('store');
        Route::get('{article}/edit', Admin\Form::class)->name('edit');
        Route::put('{article}', Admin\Update::class)->name('update');
        Route::delete('{article}', Admin\Destroy::class)->name('destroy');
    });
