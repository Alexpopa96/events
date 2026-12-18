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
                'providerProfile:id,company_name,slug,logo_path,anaf_verified_at',
                'county:id,name',
                'locality:id,name',
                'media' => fn ($query) => $query->where('is_cover', true)->orWhere('position', 0),
                'discounts' => fn ($query) => $query->running(),
            ])
            ->withAvg('approvedReviews', 'rating')
            ->withCount('approvedReviews');
    }

    /** `$day` is the date the query was boosted for, if any. */
    public static function from(Listing $listing, ?string $day = null): array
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
            'is_promoted' => $listing->is_promoted || $listing->promoted_day,
            'promoted_date' => $listing->promoted_day ? $day : null,
            'county' => $listing->county?->name,
            'locality' => $listing->locality?->name,
            'discount_label' => $listing->discountLabel(),
            'cover_url' => $listing->media->first() ? "/storage/{$listing->media->first()->path}" : null,
            'rating' => $listing->approved_reviews_avg_rating ? round((float) $listing->approved_reviews_avg_rating, 1) : null,
            'reviews_count' => $listing->approved_reviews_count,
            'provider' => [
                'company_name' => $listing->providerProfile->company_name,
                'slug' => $listing->providerProfile->slug,
                'logo_url' => $listing->providerProfile->logoUrl(),
            ],
            ...self::extras($listing),
        ];
    }

    /** Extra facts a card shows beside the basics: highlights, coverage and trust. */
    public static function extras(Listing $listing): array
    {
        return [
            'benefits' => collect($listing->benefits ?? [])->filter()->take(3)->values()->all(),
            'serves_nationwide' => (bool) $listing->serves_nationwide,
            'verified' => $listing->relationLoaded('providerProfile') && $listing->providerProfile?->isAnafVerified(),
        ];
    }
}
