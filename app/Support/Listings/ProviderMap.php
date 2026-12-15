<?php

namespace App\Support\Listings;

use App\Models\Listing;
use App\Support\Search\FuzzySearch;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the providers map counts: the published listings of active providers, optionally of one
 * category and matching a name search. A provider shows up in every county its listings serve, once.
 */
class ProviderMap
{
    public static function listings(?string $categorySlug = null, ?string $search = null): Builder
    {
        return Listing::query()
            ->publiclyVisible()
            ->whereHas('providerProfile', fn (Builder $query) => $query
                ->where('status', 'active')
                ->when($search, fn (Builder $query, string $term) => FuzzySearch::apply($query, $term, ['company_name', 'description', 'locality.name'])))
            ->when($categorySlug, fn (Builder $query, string $slug) => $query->whereHas('category', fn (Builder $category) => $category->where('slug', $slug)));
    }
}
