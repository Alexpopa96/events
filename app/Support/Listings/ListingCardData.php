<?php

namespace App\Support\Listings;

use App\Models\Listing;
use Illuminate\Database\Eloquent\Builder;

/** What a listing card needs, and the relations to load for it. */
class ListingCardData
{
    public static function withRelations(Builder $query): Builder
    {
        return $query
            ->with([
                'category:id,name,slug',
                'providerProfile:id,company_name,slug,logo_path',
                'county:id,name',
                'locality:id,name',
                'media' => fn ($query) => $query->where('is_cover', true)->orWhere('position', 0),
            ])
            ->withAvg('approvedReviews', 'rating')
            ->withCount('approvedReviews');
    }

    public static function from(Listing $listing): array
    {
        return [
            'id' => $listing->id,
            'slug' => $listing->slug,
            'title' => $listing->title,
            'category' => $listing->category->name,
            'category_slug' => $listing->category->slug,
            'price_from' => $listing->price_from,
            'price_to' => $listing->price_to,
            'price_type' => $listing->price_type,
            'is_featured' => $listing->is_featured,
            'is_promoted' => (bool) $listing->is_promoted,
            'county' => $listing->county?->name,
            'locality' => $listing->locality?->name,
            'cover_url' => $listing->media->first() ? "/storage/{$listing->media->first()->path}" : null,
            'rating' => $listing->approved_reviews_avg_rating ? round((float) $listing->approved_reviews_avg_rating, 1) : null,
            'reviews_count' => $listing->approved_reviews_count,
            'provider' => [
                'company_name' => $listing->providerProfile->company_name,
                'slug' => $listing->providerProfile->slug,
                'logo_url' => $listing->providerProfile->logoUrl(),
            ],
        ];
    }
}
