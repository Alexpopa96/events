<?php

namespace App\Http\Controllers\Providers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\County;
use App\Support\Listings\CountyCounts;
use App\Support\Listings\CountyStats;
use App\Support\Listings\ProviderMap;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The providers map: how many providers serve each county, and what they cost and score there.
 */
class Map extends Controller
{
    public function __invoke(Request $request): Response
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:100', Rule::exists('categories', 'slug')],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $listings = ProviderMap::listings($validated['category'] ?? null, $validated['q'] ?? null);

        $counts = CountyCounts::of($listings, 'listings.provider_profile_id');
        $stats = CountyStats::ofProviders($listings);

        return Inertia::render('Providers/Map', [
            'counties' => County::orderBy('name')->get(['id', 'name'])->map(fn (County $county) => [
                'id' => $county->id,
                'name' => $county->name,
                'count' => (int) ($counts[$county->id] ?? 0),
                'avg_price' => $stats[$county->id]['price'] ?? null,
                'avg_rating' => $stats[$county->id]['rating'] ?? null,
            ]),
            // Providers, not the sum of the counties: one that serves several counts in each.
            'total' => (clone $listings)->distinct()->count('listings.provider_profile_id'),
            'filters' => ['category' => $validated['category'] ?? null, 'q' => $validated['q'] ?? '', 'event_type' => null, 'available_on' => null],
            'categories' => Category::where('is_active', true)
                ->whereNull('parent_id')
                ->orderBy('position')
                ->get(['id', 'name', 'slug']),
            'eventTypes' => [],
            'alertCountyIds' => [],
        ]);
    }
}
