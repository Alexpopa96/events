<?php

use App\Support\Planning\PlanningEvent;
use App\Http\Controllers\Impersonate;
use App\Http\Middleware\KeepStaffOutOfClientPages;
use App\Support\Listings\ListingCardData;
use App\Support\Personalization\ClientHome;
use App\Support\Personalization\Recommendations;
use App\Models\Category;
use App\Models\County;
use App\Models\EventType;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Support\DashboardMetrics;
use App\Support\Seo\Seo;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

if (! function_exists('dashboardProps')) {
function dashboardProps(): array
{
    $user = auth()->user();
    $metrics = new DashboardMetrics((int) request('range', 30));

    $canUsers = $user->can('view users');
    $canProviders = $user->can('moderate providers');
    $canQuotes = $user->can('moderate quote requests');

    $kpis = [];
    $growth = [];

    if ($canUsers) {
        $kpis[] = ['key' => 'users', 'label' => 'Utilizatori', 'total' => User::count(), 'href' => '/administration/users']
            + $metrics->trend(User::class);
        $growth['users'] = $metrics->dailyCounts(User::class);
    }

    if ($canProviders) {
        $kpis[] = ['key' => 'providers', 'label' => 'Furnizori activi', 'total' => ProviderProfile::where('status', 'active')->count(), 'href' => '/administration/providers']
            + $metrics->trend(ProviderProfile::class);
        $growth['providers'] = $metrics->dailyCounts(ProviderProfile::class);
    }

    if ($canQuotes) {
        $kpis[] = ['key' => 'quote_requests', 'label' => 'Cereri de ofertă', 'total' => QuoteRequest::count(), 'href' => '/administration/quote-requests']
            + $metrics->trend(QuoteRequest::class);
        $growth['quote_requests'] = $metrics->dailyCounts(QuoteRequest::class);
    }

    if ($user->can('view dashboard')) {
        $kpis[] = ['key' => 'listings', 'label' => 'Anunțuri publicate', 'total' => Listing::where('status', 'published')->count(), 'href' => null]
            + $metrics->trend(Listing::class, fn ($query) => $query->where('status', 'published'), 'published_at');
    }

    $attention = [];

    if ($canProviders) {
        $attention[] = ['label' => 'Furnizori de aprobat', 'value' => ProviderProfile::where('status', 'pending')->count(), 'href' => '/administration/providers'];
    }

    if ($user->can('moderate listings')) {
        $attention[] = ['label' => 'Anunțuri de verificat', 'value' => Listing::where('status', 'pending_review')->count(), 'href' => '/administration/listings'];
    }

    if ($user->can('create category')) {
        $attention[] = ['label' => 'Propuneri de aprobat', 'value' => Category::where('approval_status', Category::PENDING)->count() + EventType::where('approval_status', EventType::PENDING)->count(), 'href' => '/administration/nomenclatures'];
    }

    if ($canQuotes) {
        $attention[] = ['label' => 'Cereri de moderat', 'value' => QuoteRequest::where('status', 'pending_review')->count(), 'href' => '/administration/quote-requests'];
    }

    return [
        'range' => $metrics->range(),
        'kpis' => $kpis,
        'attention' => $attention,
        'growth' => $growth ? $metrics->growth($growth) : null,
        'providerStatus' => $canProviders
            ? $metrics->statusBreakdown(ProviderProfile::class, ['active' => 'Activi', 'pending' => 'În așteptare', 'suspended' => 'Suspendați', 'rejected' => 'Respinși'])
            : [],
        'quoteStatus' => $canQuotes
            ? $metrics->statusBreakdown(QuoteRequest::class, ['open' => 'Deschise', 'pending_review' => 'De moderat', 'closed' => 'Închise', 'rejected' => 'Respinse'])
            : [],
        'topCategories' => $canQuotes ? $metrics->topCategories() : [],
        'revenue' => $user->can('view dashboard') ? $metrics->revenue() : null,
        'activity' => $metrics->activity(12, $canProviders, $canQuotes, $canUsers),
        'pendingProviders' => $canProviders
            ? ProviderProfile::where('status', 'pending')
                ->latest()
                ->take(5)
                ->with('user:id,name,email')
                ->get(['id', 'company_name', 'user_id', 'created_at'])
            : [],
    ];
}
}

if (! function_exists('homepageProps')) {
function homepageProps(): array
{
    $user = auth()->user();
    $event = $user?->hasRole('client') ? PlanningEvent::for($user) : null;

    $listings = ListingCardData::withRelations(Listing::query()->publiclyVisible())
        ->when(
            $event,
            fn ($query) => Recommendations::order($query, $event),
            fn ($query) => $query->orderByDesc('is_featured')->orderByDesc('published_at'),
        )
        ->take(4)
        ->get()
        ->map(ListingCardData::from(...));

    return [
        'categories' => Category::query()
            ->where('is_active', true)
            ->whereNull('parent_id')
            ->withCount(['listings as listings_count' => fn ($query) => $query->publiclyVisible()])
            ->orderBy('position')
            ->get(['id', 'name', 'slug']),
        'counties' => County::orderBy('name')->get(['id', 'name']),
        'listings' => $listings,
        'favoriteListingIds' => $user ? $user->favorites()->pluck('listing_id') : [],
        'stats' => [
            'providers' => ProviderProfile::where('status', 'active')->count(),
            'categories' => Category::where('is_active', true)->count(),
            'quoteRequests' => QuoteRequest::count(),
        ],
        'quoteRequests' => QuoteRequest::publiclyListed()->where('status', 'open')
            ->with(['category:id,name'])
            ->latest()
            ->take(1)
            ->get()
            ->map(fn (QuoteRequest $quoteRequest) => [
                'id' => $quoteRequest->id,
                'message' => $quoteRequest->message,
                'event_type' => $quoteRequest->event_type,
                'category' => $quoteRequest->category?->name,
                'county' => $quoteRequest->county,
                'budget_range' => $quoteRequest->budget_range,
            ]),
    ];
}
}

Route::get('/', function () {
    $user = auth()->user();

    // Staff first: an admin who also holds a client role still gets the admin panel.
    if ($user?->isStaff()) {
        return Inertia::render('Dashboard', dashboardProps());
    }

    if ($user?->hasRole('furnizor')) {
        return redirect()->route('provider.dashboard');
    }

    if ($user?->hasRole('client')) {
        return Inertia::render('Client/Dashboard', homepageProps() + ['personal' => ClientHome::for($user)]);
    }

    if ($user?->can('view dashboard')) {
        return Inertia::render('Dashboard', dashboardProps());
    }

    return Inertia::render('Welcome', homepageProps() + [
        'seo' => Seo::make(
            'EventsHub — furnizori pentru nunți, botezuri și evenimente',
            'Găsește fotografi, DJ, formații, restaurante și alți furnizori pentru evenimentul tău. Compară prețuri și recenzii reale și primește oferte gratuite.',
            route('home'),
        )
            ->jsonLd([
                '@type' => 'Organization',
                'name' => Seo::BRAND,
                'url' => route('home'),
                'logo' => url('/icons/icon-512.png'),
            ])
            ->jsonLd([
                '@type' => 'WebSite',
                'name' => Seo::BRAND,
                'url' => route('home'),
                'inLanguage' => 'ro-RO',
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('listings.index').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ])
            ->toArray(),
    ]);
})->name('home');

Route::get('/dashboard', function () {
    return redirect('/');
})->middleware(['web', 'auth', 'can:view dashboard'])->name('dashboard');

Route::post('/impersonate/{id}', [Impersonate::class, 'impersonate'])->middleware('auth');
Route::post('/exitimpersonate', [Impersonate::class, 'exitImpersonate'])->middleware('auth');

//Route::middleware([
//    'auth:sanctum',
//    config('jetstream.auth_session'),
//    'verified',
//])->group(function () {
//    Route::get('/dashboard', function () {
//        return Inertia::render('Dashboard');
//    })->name('dashboard');
//});

Route::get('oferte/{offer}/pdf', \App\Http\Controllers\Offers\Pdf::class)->middleware('auth')->name('offers.pdf');

require __DIR__.'/app/permissions.php';
require __DIR__.'/app/users.php';
require __DIR__.'/app/roles.php';
require __DIR__.'/app/provider.php';
require __DIR__.'/app/onboarding.php';
require __DIR__.'/app/client_event.php';
require __DIR__.'/app/administration-providers.php';
require __DIR__.'/app/administration-quote-requests.php';
require __DIR__.'/app/administration-reviews.php';
require __DIR__.'/app/administration-listings.php';
require __DIR__.'/app/administration-categories.php';
require __DIR__.'/app/administration-nomenclatures.php';
require __DIR__.'/app/administration-subscriptions.php';
require __DIR__.'/app/administration-settings.php';
require __DIR__.'/app/client_auth.php';
require __DIR__.'/app/two_factor.php';
Route::middleware(KeepStaffOutOfClientPages::class)->group(__DIR__.'/app/listings.php');
require __DIR__.'/app/push-subscriptions.php';
require __DIR__.'/app/promotion-reminders.php';
require __DIR__.'/app/search.php';
require __DIR__.'/app/seo.php';
require __DIR__.'/app/articles.php';
require __DIR__.'/app/planning.php';
require __DIR__.'/app/invitation-shop.php';
