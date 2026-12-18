<?php

use App\Http\Controllers\Messages\Store as MessagesStore;
use App\Http\Controllers\Provider\Bookings\Deposit as BookingsDeposit;
use App\Http\Controllers\Provider\Bookings\Index as BookingsIndex;
use App\Http\Controllers\Provider\Availability\BulkDestroy as AvailabilityBulkDestroy;
use App\Http\Controllers\Provider\Availability\Destroy as AvailabilityDestroy;
use App\Http\Controllers\Provider\Listings\Activate as ListingsActivate;
use App\Http\Controllers\Provider\Availability\Index as AvailabilityIndex;
use App\Http\Controllers\Provider\Availability\Store as AvailabilityStore;
use App\Http\Controllers\Provider\DashboardController;
use App\Http\Controllers\Provider\Leads\Index as LeadsIndex;
use App\Http\Controllers\Provider\Leads\MarkContacted;
use App\Http\Controllers\Provider\Leads\SendMessage as LeadsSendMessage;
use App\Http\Controllers\Provider\Listings\Create as ListingsCreate;
use App\Http\Controllers\Provider\Listings\Duplicate as ListingsDuplicate;
use App\Http\Controllers\Provider\Listings\UpdatePrice as ListingsUpdatePrice;
use App\Http\Controllers\Provider\Listings\Destroy as ListingsDestroy;
use App\Http\Controllers\Provider\Listings\Edit as ListingsEdit;
use App\Http\Controllers\Provider\Listings\Index as ListingsIndex;
use App\Http\Controllers\Provider\Listings\Media\Destroy as ListingsMediaDestroy;
use App\Http\Controllers\Provider\Listings\Media\Reorder as ListingsMediaReorder;
use App\Http\Controllers\Provider\Listings\Media\SetCover as ListingsMediaSetCover;
use App\Http\Controllers\Provider\Listings\Media\Store as ListingsMediaStore;
use App\Http\Controllers\Provider\Listings\Store as ListingsStore;
use App\Http\Controllers\Provider\Listings\Update as ListingsUpdate;
use App\Http\Controllers\Provider\Discounts\Destroy as DiscountsDestroy;
use App\Http\Controllers\Provider\Discounts\Index as DiscountsIndex;
use App\Http\Controllers\Provider\Discounts\Store as DiscountsStore;
use App\Http\Controllers\Provider\Discounts\Toggle as DiscountsToggle;
use App\Http\Controllers\Provider\Discounts\Update as DiscountsUpdate;
use App\Http\Controllers\Provider\Invoices\Show as InvoicesShow;
use App\Http\Controllers\Provider\Messages\Index as MessagesIndex;
use App\Http\Controllers\Provider\Offers\Create as OffersCreate;
use App\Http\Controllers\Provider\Offers\Destroy as OffersDestroy;
use App\Http\Controllers\Provider\Offers\Index as OffersIndex;
use App\Http\Controllers\Provider\Offers\Store as OffersStore;
use App\Http\Controllers\Provider\PendingApproval;
use App\Http\Controllers\Provider\Profile\Edit as ProfileEdit;
use App\Http\Controllers\Provider\Profile\Update as ProfileUpdate;
use App\Http\Controllers\Provider\Promotions\Destroy as PromotionsDestroy;
use App\Http\Controllers\Provider\Promotions\Reminders as PromotionsReminders;
use App\Http\Controllers\Provider\Promotions\Store as PromotionsStore;
use App\Http\Controllers\Provider\Reviews\DestroyReply as ReviewsDestroyReply;
use App\Http\Controllers\Provider\Reviews\Index as ReviewsIndex;
use App\Http\Controllers\Provider\Reviews\Reply as ReviewsReply;
use App\Http\Controllers\Provider\Subscription\Checkout as SubscriptionCheckout;
use App\Http\Controllers\Provider\Subscription\Index as SubscriptionIndex;
use App\Http\Controllers\Provider\Subscription\Pay as SubscriptionPay;
use App\Http\Controllers\Provider\Subscription\CancelRequest as SubscriptionCancelRequest;
use App\Http\Controllers\Provider\Subscription\CardController as SubscriptionCard;
use App\Http\Controllers\Provider\Subscription\Update as SubscriptionUpdate;
use App\Http\Middleware\EnsureProviderIsApproved;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:view provider dashboard'])
    ->prefix('furnizor')
    ->as('provider.')
    ->group(function () {
        Route::get('in-asteptare', PendingApproval::class)->name('pending');

        Route::middleware(EnsureProviderIsApproved::class)->group(function () {
            Route::get('dashboard', DashboardController::class)->name('dashboard');

            Route::prefix('anunturi')->as('listings.')->group(function () {
                Route::get('', ListingsIndex::class)->name('index');
                Route::get('creeaza', ListingsCreate::class)->name('create')->middleware('email.verified');
                Route::post('', ListingsStore::class)->name('store')->middleware('email.verified');
                Route::get('{listing}/editeaza', ListingsEdit::class)->name('edit');
                Route::put('{listing}', ListingsUpdate::class)->name('update')->middleware('email.verified');
                Route::delete('{listing}', ListingsDestroy::class)->name('destroy');
                Route::post('{listing}/duplica', ListingsDuplicate::class)->name('duplicate')->middleware('email.verified');
                Route::post('{listing}/activeaza', ListingsActivate::class)->name('activate')->middleware('email.verified');
                Route::patch('{listing}/pret', ListingsUpdatePrice::class)->name('price')->middleware('email.verified');

                Route::prefix('{listing}/media')->as('media.')->group(function () {
                    Route::post('', ListingsMediaStore::class)->name('store')->middleware('email.verified');
                    Route::patch('reorder', ListingsMediaReorder::class)->name('reorder');
                    Route::patch('{media}/cover', ListingsMediaSetCover::class)->name('cover');
                    Route::delete('{media}', ListingsMediaDestroy::class)->name('destroy');
                });
            });

            Route::prefix('recenzii')->as('reviews.')->group(function () {
                Route::get('', ReviewsIndex::class)->name('index');
                Route::put('{review}/raspuns', ReviewsReply::class)->middleware('throttle:30,1')->name('reply')->middleware('email.verified');
                Route::delete('{review}/raspuns', ReviewsDestroyReply::class)->name('reply.destroy');
            });

            Route::prefix('profil')->as('profile.')->group(function () {
                Route::get('', ProfileEdit::class)->name('edit');
                Route::post('', ProfileUpdate::class)->name('update');
            });

            Route::prefix('abonament')->as('subscription.')->group(function () {
                Route::get('', SubscriptionIndex::class)->name('index');
                Route::put('', SubscriptionUpdate::class)->name('update');
                Route::get('plata/{plan}', SubscriptionCheckout::class)->name('checkout');
                Route::post('plata/{plan}', SubscriptionPay::class)->middleware('throttle:10,1')->name('pay');
                Route::delete('cerere/{planRequest}', SubscriptionCancelRequest::class)->name('request.cancel');
                Route::controller(SubscriptionCard::class)->prefix('card')->as('card.')->middleware('throttle:20,1')->group(function () {
                    Route::post('', 'store')->name('store');
                    Route::patch('', 'update')->name('update');
                    Route::delete('', 'destroy')->name('destroy');
                    Route::post('reinnoire', 'renew')->name('renew');
                });
            });

            Route::get('facturi/{invoice}', InvoicesShow::class)->name('invoices.show');

            Route::prefix('mesaje')->as('messages.')->group(function () {
                Route::get('{conversation?}', MessagesIndex::class)->name('index');
                Route::post('{conversation}', MessagesStore::class)->middleware('throttle:60,1')->name('store')->middleware('email.verified');
            });

            Route::prefix('cereri-oferta')->as('leads.')->group(function () {
                Route::get('', LeadsIndex::class)->name('index');
                Route::post('{lead}/contactat', MarkContacted::class)->name('contacted');
                Route::post('{lead}/mesaj', LeadsSendMessage::class)->middleware('throttle:30,1')->name('message')->middleware('email.verified');
                Route::get('{lead}/oferta', OffersCreate::class)->name('offer.create');
                Route::post('{lead}/oferta', OffersStore::class)->middleware('throttle:20,1')->name('offer.store')->middleware('email.verified');
            });

            Route::prefix('oferte')->as('offers.')->group(function () {
                Route::get('', OffersIndex::class)->name('index');
                Route::delete('{offer}', OffersDestroy::class)->name('destroy');
            });

            Route::prefix('rezervari')->as('bookings.')->group(function () {
                Route::get('', BookingsIndex::class)->name('index');
                Route::patch('{offer}/avans', BookingsDeposit::class)->middleware('throttle:60,1')->name('deposit');
            });

            Route::prefix('promovari')->as('promotions.')->group(function () {
                Route::post('', PromotionsStore::class)->middleware(['throttle:20,1', 'email.verified'])->name('store');
                Route::put('mementouri', PromotionsReminders::class)->name('reminders');
                Route::delete('{promotion}', PromotionsDestroy::class)->name('destroy');
            });

            Route::prefix('promotii')->as('discounts.')->group(function () {
                Route::get('', DiscountsIndex::class)->name('index');
                Route::post('', DiscountsStore::class)->middleware(['throttle:30,1', 'email.verified'])->name('store');
                Route::put('{discount}', DiscountsUpdate::class)->middleware(['throttle:30,1', 'email.verified'])->name('update');
                Route::patch('{discount}/stare', DiscountsToggle::class)->name('toggle');
                Route::delete('{discount}', DiscountsDestroy::class)->name('destroy');
            });

            Route::prefix('calendar')->as('availability.')->group(function () {
                Route::get('', AvailabilityIndex::class)->name('index');
                Route::post('', AvailabilityStore::class)->name('store');
                Route::delete('', AvailabilityBulkDestroy::class)->name('bulk-destroy');
                Route::delete('{availabilityBlock}', AvailabilityDestroy::class)->name('destroy');
            });
        });
    });
