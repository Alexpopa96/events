<?php

namespace App\Http\Controllers\Providers;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\County;
use App\Models\ProviderProfile;
use App\Support\Listings\ProviderMap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The first few providers of one county, for the preview panel on the providers map.
 */
class MapCounty extends Controller
{
    private const PREVIEW = 4;

    public function __invoke(Request $request, County $county): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:100', Rule::exists('categories', 'slug')],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $listings = ProviderMap::listings($validated['category'] ?? null, $validated['q'] ?? null)->servingCounties([$county->id]);
        $providerIds = (clone $listings)->reorder()->toBase()->select('listings.provider_profile_id');

        $total = (clone $listings)->distinct()->count('listings.provider_profile_id');

        $byCategory = (clone $listings)->reorder()->toBase()
            ->select('listings.category_id', DB::raw('count(distinct listings.provider_profile_id) as total'))
            ->groupBy('listings.category_id')
            ->orderByDesc('total')
            ->limit(6)
            ->pluck('total', 'category_id');
        $categoryNames = Category::whereIn('id', $byCategory->keys())->pluck('name', 'id');

        // The towns of this county where most providers are based.
        $localities = (clone $listings)->reorder()->toBase()
            ->join('provider_profiles', 'provider_profiles.id', '=', 'listings.provider_profile_id')
            ->join('localities', 'localities.id', '=', 'provider_profiles.locality_id')
            ->where('localities.county_id', $county->id)
            ->select('localities.name', DB::raw('count(distinct provider_profiles.id) as total'))
            ->groupBy('localities.id', 'localities.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'count' => (int) $row->total])
            ->values();

        $pins = (clone $listings)->reorder()->toBase()
            ->join('provider_profiles', 'provider_profiles.id', '=', 'listings.provider_profile_id')
            ->join('localities', 'localities.id', '=', 'provider_profiles.locality_id')
            ->where('localities.county_id', $county->id)
            ->whereNotNull('localities.latitude')
            ->whereNotNull('localities.longitude')
            ->select('localities.name', 'localities.latitude', 'localities.longitude', DB::raw('count(distinct provider_profiles.id) as total'))
            ->groupBy('localities.id', 'localities.name', 'localities.latitude', 'localities.longitude')
            ->orderByDesc('total')
            ->limit(40)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'lat' => (float) $row->latitude, 'lon' => (float) $row->longitude, 'count' => (int) $row->total])
            ->values();

        $providers = ProviderProfile::query()
            ->whereIn('id', $providerIds)
            ->with(['county:id,name', 'locality:id,name', 'listings' => fn ($query) => $query->publiclyVisible()->with('category:id,name,slug')])
            ->withAvg(['reviews as reviews_avg_rating' => fn ($query) => $query->where('status', 'approved')], 'rating')
            ->withMin(['listings as min_price' => fn ($query) => $query->publiclyVisible()->where('price_type', '!=', 'on_request')->whereNotNull('price_from')], 'price_from')
            ->orderByPlanPriority()
            ->orderByDesc('reviews_avg_rating')
            ->take(self::PREVIEW)
            ->get()
            ->map(function (ProviderProfile $provider) {
                $category = $provider->listings->pluck('category')->filter()->first();

                return [
                    'id' => $provider->id,
                    'slug' => $provider->slug,
                    'title' => $provider->company_name,
                    'category' => $category?->name,
                    'category_slug' => $category?->slug,
                    'provider' => implode(', ', array_filter([$provider->locality?->name, $provider->county?->name])),
                    'price_from' => $provider->min_price,
                    'price_type' => $provider->min_price !== null ? 'starting_from' : 'on_request',
                    'cover_url' => $provider->coverUrl() ?? $provider->logoUrl(),
                    'rating' => $provider->reviews_avg_rating ? round((float) $provider->reviews_avg_rating, 1) : null,
                ];
            });

        return response()->json([
            'county' => ['id' => $county->id, 'name' => $county->name],
            'total' => $total,
            'localities' => $localities,
            'pins' => $pins,
            'categories' => $byCategory->map(fn ($count, $id) => ['name' => $categoryNames[$id] ?? '–', 'count' => (int) $count])->values(),
            'listings' => $providers,
        ]);
    }
}
