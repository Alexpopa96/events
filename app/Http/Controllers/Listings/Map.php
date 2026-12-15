<?php

namespace App\Http\Controllers\Listings;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Support\EventTypes;
use App\Support\Listings\CountyCounts;
use App\Support\Listings\CountyStats;
use App\Support\Listings\ListingFilters;
use App\Support\Listings\ListingQueryScope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class Map extends Controller
{
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:100', Rule::exists('categories', 'slug')],
            'event_type' => ['nullable', 'string', Rule::in(EventTypes::values())],
            // Only listings whose provider is free that day.
            'available_on' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $listings = ListingQueryScope::apply(
            Listing::query()->publiclyVisible(),
            ListingFilters::fromValidated($validated)
        );

        $counts = CountyCounts::of($listings);
        $stats = CountyStats::of($listings);

        $counties = County::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (County $county) => [
                'id' => $county->id,
                'name' => $county->name,
                'count' => (int) ($counts[$county->id] ?? 0),
                'avg_price' => $stats[$county->id]['price'] ?? null,
                'avg_rating' => $stats[$county->id]['rating'] ?? null,
            ]);

        return Inertia::render('Listings/Map', [
            'counties' => $counties,
            // Listings, not the sum of the counties: one that serves several counties counts in each.
            'total' => $listings->count(),
            'filters' => [
                'category' => $validated['category'] ?? null,
                'event_type' => $validated['event_type'] ?? null,
                'available_on' => $validated['available_on'] ?? null,
            ],
            'alertCountyIds' => $this->alertCountyIds($request, $validated),
            'categories' => Category::where('is_active', true)
                ->whereNull('parent_id')
                ->orderBy('position')
                ->get(['id', 'name', 'slug']),
            'eventTypes' => EventTypes::options(),
        ]);
    }

    /**
     * Counties the client already has a saved-search alert for, with the map's current
     * category and event type, so the preview can say so instead of offering it again.
     *
     * @return list<int>
     */
    private function alertCountyIds(Request $request, array $validated): array
    {
        $user = $request->user();

        if (! $user?->can('save search')) {
            return [];
        }

        $categories = array_filter([$validated['category'] ?? null]);
        $eventTypes = array_filter([$validated['event_type'] ?? null]);

        return $user->savedSearches()->get()
            ->filter(function ($search) use ($categories, $eventTypes) {
                $filters = $search->filters;

                return count($filters['county_ids'] ?? []) === 1
                    && array_values($filters['categories'] ?? []) == array_values($categories)
                    && array_values($filters['event_types'] ?? []) == array_values($eventTypes)
                    && empty(array_filter([$filters['q'] ?? null, $filters['price_min'] ?? null, $filters['price_max'] ?? null, $filters['rating'] ?? null, $filters['featured'] ?? null]));
            })
            ->map(fn ($search) => (int) $search->filters['county_ids'][0])
            ->unique()
            ->values()
            ->all();
    }
}
