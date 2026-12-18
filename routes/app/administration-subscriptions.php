<?php

use App\Http\Controllers\Administration\DatePromotions;
use App\Http\Controllers\Administration\Invoices;
use App\Http\Controllers\Administration\PlanRequests;
use App\Http\Controllers\Administration\PlusOrders;
use App\Http\Controllers\Administration\SubscriptionPlans;
use App\Http\Controllers\Administration\Subscriptions;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:view subscriptions'])
    ->prefix('administration')
    ->as('administration.')
    ->group(function () {
        Route::get('subscription-plans', SubscriptionPlans\Index::class)->name('subscription-plans.index');

        Route::middleware('can:edit subscription plans')->group(function () {
            Route::get('subscription-plans/{plan}/edit', SubscriptionPlans\Edit::class)->name('subscription-plans.edit');
            Route::put('subscription-plans/{plan}', SubscriptionPlans\Update::class)->name('subscription-plans.update');
        });

        Route::get('subscriptions', Subscriptions\Index::class)->name('subscriptions.index');

        Route::get('invoices', Invoices\Index::class)->name('invoices.index');
        Route::get('invoices/{invoice}', Invoices\Show::class)->name('invoices.show');

        Route::middleware('can:manage provider subscription')->group(function () {
            Route::post('providers/{provider}/subscription', Subscriptions\Store::class)->name('subscriptions.store');
            Route::post('subscriptions/{subscription}/extend', Subscriptions\Extend::class)->name('subscriptions.extend');
            Route::post('subscriptions/{subscription}/cancel', Subscriptions\Cancel::class)->name('subscriptions.cancel');
            Route::post('plan-requests/{planRequest}/confirm', PlanRequests\Confirm::class)->name('plan-requests.confirm');
            Route::post('plan-requests/{planRequest}/reject', PlanRequests\Reject::class)->name('plan-requests.reject');
            Route::post('plus-orders/{plusOrder}/confirm', PlusOrders\Confirm::class)->name('plus-orders.confirm');
            Route::post('plus-orders/{plusOrder}/reject', PlusOrders\Reject::class)->name('plus-orders.reject');
            Route::post('date-promotions/{promotion}/confirm', DatePromotions\Confirm::class)->name('date-promotions.confirm');
            Route::post('date-promotions/{promotion}/reject', DatePromotions\Reject::class)->name('date-promotions.reject');
        });
    });
