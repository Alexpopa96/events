<?php

namespace App\Support\Listings;

use App\Models\County;
use App\Models\Listing;
use App\Models\ProviderProfile;
use Illuminate\Database\Eloquent\Builder;

/**
 * Average starting price and average rating of the listings that serve each county, for the map.
 *
 * "Serve" follows the same rule as CountyCounts: the home county, every extra county, or all of
 * them for a listing that works nationwide.
 */
class CountyStats
{
    /**
     * @param  Builder  $listings  Already narrowed to what should be counted.
     * @return array<int, array{price: int|null, rating: float|null}> County id => averages; counties with no data are absent.
     */
    public static function of(Builder $listings): array
    {
        $rows = (clone $listings)
            ->reorder()
            ->select(['listings.id', 'listings.county_id', 'listings.serves_nationwide', 'listings.price_from', 'listings.price_type'])
            ->withAvg('approvedReviews', 'rating')
            ->with('servedCounties:counties.id')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $everyCounty = County::pluck('id');
        $sums = [];

        /** @var Listing $listing */
        foreach ($rows as $listing) {
            $counties = $listing->serves_nationwide
                ? $everyCounty
                : $listing->servedCounties->pluck('id')->push($listing->county_id)->filter()->unique();

            $price = $listing->price_type !== 'on_request' && $listing->price_from !== null ? (float) $listing->price_from : null;
            $rating = $listing->approved_reviews_avg_rating !== null ? (float) $listing->approved_reviews_avg_rating : null;

            foreach ($counties as $id) {
                $sums[$id] ??= ['price' => 0.0, 'prices' => 0, 'rating' => 0.0, 'ratings' => 0];

                if ($price !== null) {
                    $sums[$id]['price'] += $price;
                    $sums[$id]['prices']++;
                }

                if ($rating !== null) {
                    $sums[$id]['rating'] += $rating;
                    $sums[$id]['ratings']++;
                }
            }
        }

        return collect($sums)->map(fn (array $sum) => [
            'price' => $sum['prices'] ? (int) round($sum['price'] / $sum['prices']) : null,
            'rating' => $sum['ratings'] ? round($sum['rating'] / $sum['ratings'], 1) : null,
        ])->all();
    }

    /**
     * The same averages, but per provider: a provider's price is its cheapest listing and its rating
     * is the average of its reviews, and each provider counts once in every county it serves.
     *
     * @return array<int, array{price: int|null, rating: float|null}>
     */
    public static function ofProviders(Builder $listings): array
    {
        $rows = (clone $listings)
            ->reorder()
            ->select(['listings.id', 'listings.provider_profile_id', 'listings.county_id', 'listings.serves_nationwide', 'listings.price_from', 'listings.price_type'])
            ->with('servedCounties:counties.id')
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $everyCounty = County::pluck('id');
        $ratings = ProviderProfile::whereIn('id', $rows->pluck('provider_profile_id')->unique())
            ->withAvg(['reviews as reviews_avg_rating' => fn ($query) => $query->where('status', 'approved')], 'rating')
            ->pluck('reviews_avg_rating', 'id');

        $providers = [];

        /** @var Listing $listing */
        foreach ($rows as $listing) {
            $provider = &$providers[$listing->provider_profile_id];
            $provider ??= ['counties' => collect(), 'price' => null];

            $provider['counties'] = $provider['counties']->merge(
                $listing->serves_nationwide
                    ? $everyCounty
                    : $listing->servedCounties->pluck('id')->push($listing->county_id)->filter()
            );

            if ($listing->price_type !== 'on_request' && $listing->price_from !== null) {
                $provider['price'] = min($provider['price'] ?? INF, (float) $listing->price_from);
            }
            unset($provider);
        }

        $sums = [];

        foreach ($providers as $id => $provider) {
            $rating = $ratings[$id] ?? null;

            foreach ($provider['counties']->unique() as $countyId) {
                $sums[$countyId] ??= ['price' => 0.0, 'prices' => 0, 'rating' => 0.0, 'ratings' => 0];

                if ($provider['price'] !== null) {
                    $sums[$countyId]['price'] += $provider['price'];
                    $sums[$countyId]['prices']++;
                }

                if ($rating !== null) {
                    $sums[$countyId]['rating'] += (float) $rating;
                    $sums[$countyId]['ratings']++;
                }
            }
        }

        return collect($sums)->map(fn (array $sum) => [
            'price' => $sum['prices'] ? (int) round($sum['price'] / $sum['prices']) : null,
            'rating' => $sum['ratings'] ? round($sum['rating'] / $sum['ratings'], 1) : null,
        ])->all();
    }
}
