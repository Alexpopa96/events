<?php

namespace App\Support\Listings;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * How many listings (or providers) serve each county, for the filter facets and the map.
 *
 * A listing counts in its home county, in every extra county it lists and, when it serves the
 * whole country, in all of them. That is the same rule as Listing::servingCounties(), so a number
 * shown next to a county matches what picking that county returns.
 */
class CountyCounts
{
    /**
     * @param  Builder  $listings  Already narrowed to what should be counted.
     * @param  string  $distinct  What to count once per county: 'listings.id', or 'listings.provider_profile_id' for providers.
     * @return Collection<int, int> County id => count; counties with nothing are absent.
     */
    public static function of(Builder $listings, string $distinct = 'listings.id'): Collection
    {
        $base = fn () => (clone $listings)->reorder()->toBase();
        $item = DB::raw("{$distinct} as item");

        $home = $base()
            ->where('listings.serves_nationwide', false)
            ->whereNotNull('listings.county_id')
            ->select('listings.county_id as county_id', $item);

        $extra = DB::table('listing_county')
            ->join('listings', 'listings.id', '=', 'listing_county.listing_id')
            ->whereIn('listings.id', $base()->select('listings.id'))
            ->where('listings.serves_nationwide', false)
            ->where(fn ($query) => $query
                ->whereNull('listings.county_id')
                ->orWhereColumn('listing_county.county_id', '!=', 'listings.county_id'))
            ->select('listing_county.county_id as county_id', $item);

        $nationwide = $base()
            ->where('listings.serves_nationwide', true)
            ->crossJoin('counties')
            ->select('counties.id as county_id', $item);

        return DB::query()
            ->fromSub($home->unionAll($extra)->unionAll($nationwide), 'served')
            ->selectRaw('county_id, count(distinct item) as total')
            ->groupBy('county_id')
            ->pluck('total', 'county_id')
            ->map(fn ($total) => (int) $total);
    }
}
