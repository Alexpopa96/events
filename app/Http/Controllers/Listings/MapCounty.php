<?php

namespace App\Http\Controllers\Listings;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Support\EventTypes;
use App\Support\Listings\ListingFilters;
use App\Support\Listings\ListingQueryScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The first few listings of one county, for the preview panel on the map page.
 */
class MapCounty extends Controller
{
    private const PREVIEW = 4;

    public function __invoke(Request $request, County $county): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:100', Rule::exists('categories', 'slug')],
            'event_type' => ['nullable', 'string', Rule::in(EventTypes::values())],
            'available_on' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $query = ListingQueryScope::apply(
            Listing::query()->publiclyVisible(),
            ListingFilters::fromValidated([...$validated, 'county_ids' => [$county->id]])
        );

        $total = (clone $query)->count();

        // What the county is mostly about, for comparing it with another one.
        $byCategory = (clone $query)->reorder()->toBase()
            ->select('listings.category_id', DB::raw('count(*) as total'))
            ->groupBy('listings.category_id')
            ->orderByDesc('total')
            ->limit(6)
            ->pluck('total', 'category_id');
        $categoryNames = Category::whereIn('id', $byCategory->keys())->pluck('name', 'id');

        // The towns of this county that have the most listings.
        $localities = (clone $query)->reorder()->toBase()
            ->join('localities', 'localities.id', '=', 'listings.locality_id')
            ->where('localities.county_id', $county->id)
            ->select('localities.name', DB::raw('count(*) as total'))
            ->groupBy('localities.id', 'localities.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'count' => (int) $row->total])
            ->values();

        // Every town of the county that has coordinates, to drop pins on the map.
        $pins = (clone $query)->reorder()->toBase()
            ->join('localities', 'localities.id', '=', 'listings.locality_id')
            ->where('localities.county_id', $county->id)
            ->whereNotNull('localities.latitude')
            ->whereNotNull('localities.longitude')
            ->select('localities.name', 'localities.latitude', 'localities.longitude', DB::raw('count(*) as total'))
            ->groupBy('localities.id', 'localities.name', 'localities.latitude', 'localities.longitude')
            ->orderByDesc('total')
            ->limit(40)
            ->get()
            ->map(fn ($row) => ['name' => $row->name, 'lat' => (float) $row->latitude, 'lon' => (float) $row->longitude, 'count' => (int) $row->total])
            ->values();

        $listings = $query
            ->with([
                'category:id,name,slug',
                'providerProfile:id,company_name,slug',
                'media' => fn ($media) => $media->where('is_cover', true)->orWhere('position', 0),
            ])
            ->withAvg('approvedReviews', 'rating')
            ->orderByDesc('is_featured')
            ->orderByPlanPriority()
            ->orderByDesc('published_at')
            ->take(self::PREVIEW)
            ->get()
            ->map(fn (Listing $listing) => [
                'id' => $listing->id,
                'slug' => $listing->slug,
                'title' => $listing->title,
                'category' => $listing->category->name,
                'category_slug' => $listing->category->slug,
                'provider' => $listing->providerProfile->company_name,
                'price_from' => $listing->price_from,
                'price_type' => $listing->price_type,
                'cover_url' => $listing->media->first() ? "/storage/{$listing->media->first()->path}" : null,
                'rating' => $listing->approved_reviews_avg_rating ? round((float) $listing->approved_reviews_avg_rating, 1) : null,
            ]);

        return response()->json([
            'county' => ['id' => $county->id, 'name' => $county->name],
            'total' => $total,
            'localities' => $localities,
            'pins' => $pins,
            'categories' => $byCategory->map(fn ($count, $id) => ['name' => $categoryNames[$id] ?? '–', 'count' => (int) $count])->values(),
            'listings' => $listings,
        ]);
    }
}
