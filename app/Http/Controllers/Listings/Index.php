<?php

namespace App\Http\Controllers\Listings;

use App\Support\Planning\PlanningEvent;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\DatePromotion;
use App\Models\Listing;
use App\Support\Listings\ListingCardData;
use App\Support\EventTypes;
use App\Support\Listings\ListingFacets;
use App\Support\Listings\ListingFilters;
use App\Support\Listings\ListingQueryScope;
use App\Support\Personalization\Recommendations;
use App\Support\PromotionStats;
use App\Support\Seo\Seo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    public function __invoke(Request $request, ListingFacets $facets): Response
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['string', 'max:100'],
            'event_type' => ['nullable', 'string', Rule::in(EventTypes::values())],
            'event_types' => ['nullable', 'array'],
            'event_types.*' => ['string', Rule::in(EventTypes::values())],
            'county_ids' => ['nullable', 'array'],
            'county_ids.*' => ['integer', 'exists:counties,id'],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0'],
            'rating' => ['nullable', 'numeric', 'in:4,4.5'],
            'featured' => ['nullable', 'boolean'],
            'available_on' => ['nullable', 'date', 'after_or_equal:today'],
            'sort' => ['nullable', 'in:recommended,newest,price_asc,price_desc,rating'],
        ]);

        $event = $request->user()?->hasRole('client') ? PlanningEvent::for($request->user()) : null;
        $defaultSort = $event ? 'recommended' : 'newest';
        $sort = $validated['sort'] ?? $defaultSort;

        if ($sort === 'recommended' && ! $event) {
            $sort = 'newest';
        }
        $filters = ListingFilters::fromValidated($validated);

        // The day the visitor is looking for: the one filtered by, else their event's. A sort the
        // visitor chose (price, rating) is left alone.
        $day = in_array($sort, ['newest', 'recommended'], true) ? ($filters->availableOn ?? $event?->upcomingDay()) : null;
        $dayCounties = $filters->countyIds ?: array_filter([$event?->county_id]);

        $listings = ListingQueryScope::apply(
            Listing::query()
                ->publiclyVisible()
                ->with([
                    'category:id,name,slug',
                    'providerProfile:id,company_name,slug,logo_path,anaf_verified_at',
                    'county:id,name',
                    'locality:id,name',
                    'media' => fn ($query) => $query->where('is_cover', true)->orWhere('position', 0),
                    'discounts' => fn ($query) => $query->running(),
                ])
                ->withAvg('approvedReviews', 'rating')
                ->withCount('approvedReviews'),
            $filters
        )
            ->when($day, fn ($query) => DatePromotion::boost($query, $day, $dayCounties))
            ->when($sort === 'price_asc', fn ($query) => $query->orderByRaw('price_from IS NULL, price_from asc'))
            ->when($sort === 'price_desc', fn ($query) => $query->orderByRaw('price_from IS NULL, price_from desc'))
            ->when($sort === 'rating', fn ($query) => $query->orderByDesc('approved_reviews_avg_rating'))
            ->when($sort === 'newest', fn ($query) => $query->orderByDesc('is_featured')->orderByPlanPriority()->orderByDesc('published_at'))
            ->when($event && ! $filters->countyIds, fn ($query) => Recommendations::nearby($query, $event))
            ->when($sort === 'recommended', fn ($query) => Recommendations::order($query, $event))
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Listing $listing) => $this->present($listing, $day));

        PromotionStats::shown($request, collect($listings->items())->whereNotNull('promoted_date')->pluck('id'), $day);

        $user = $request->user();
        $favoriteListingIds = $user
            ? $user->favorites()->pluck('listing_id')
            : collect();

        $facetData = $facets->compute(
            Listing::query()->publiclyVisible(),
            $filters,
            ['counties', 'rating', 'featured', 'price', 'categories', 'event_types']
        );

        return Inertia::render('Listings/Index', [
            'seo' => Seo::make(
                'Anunțuri furnizori evenimente — prețuri și recenzii',
                'Caută printre anunțurile furnizorilor de evenimente: filtrează după categorie, județ, buget și rating, verifică disponibilitatea și cere oferte gratuite.',
                route('listings.index'),
            )->forIndexPage($request)->toArray(),
            'listings' => $listings,
            'favoriteListingIds' => $favoriteListingIds,
            'filters' => [
                'q' => $validated['q'] ?? '',
                'categories' => $filters->categorySlugs,
                'event_types' => $filters->eventTypes,
                'county_ids' => $validated['county_ids'] ?? [],
                'price_min' => $validated['price_min'] ?? null,
                'price_max' => $validated['price_max'] ?? null,
                'rating' => $validated['rating'] ?? null,
                'featured' => $validated['featured'] ?? false,
                'available_on' => $validated['available_on'] ?? null,
                'sort' => $sort,
            ],
            'defaultSort' => $defaultSort,
            'categories' => Category::where('is_active', true)
                ->whereNull('parent_id')
                ->orderBy('position')
                ->get(['id', 'name', 'slug']),
            'eventTypes' => EventTypes::options(),
            'counties' => $facetData['counties'],
            'facets' => [
                'rating' => $facetData['rating'],
                'featured' => $facetData['featured'],
                'price' => $facetData['price'],
                'categories' => $facetData['categories'],
                'event_types' => $facetData['event_types'],
            ],
        ]);
    }

    private function present(Listing $listing, ?string $day): array
    {
        return ListingCardData::from($listing, $day);
    }
}
