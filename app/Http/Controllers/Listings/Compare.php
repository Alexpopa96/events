<?php

namespace App\Http\Controllers\Listings;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Support\EventTypes;
use App\Support\Listings\ListingCardData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Side-by-side comparison of up to four listings picked by the visitor. */
class Compare extends Controller
{
    public const MAX = 4;

    public function __invoke(Request $request): Response
    {
        $slugs = collect($request->query('anunturi', []))
            ->filter(fn ($slug) => is_string($slug) && $slug !== '')
            ->unique()
            ->take(self::MAX)
            ->values();

        $found = $slugs->isEmpty()
            ? collect()
            : ListingCardData::withRelations(Listing::query()->publiclyVisible())
                ->whereIn('slug', $slugs)
                ->get()
                ->sortBy(fn (Listing $listing) => $slugs->search($listing->slug))
                ->values();

        return Inertia::render('Listings/Compare', [
            'listings' => $found->map(fn (Listing $listing) => [
                ...ListingCardData::from($listing),
                'benefits' => collect($listing->benefits ?? [])->filter()->values()->all(),
                'deposit_type' => $listing->deposit_type,
                'deposit_value' => $listing->deposit_value,
                'event_types' => collect($listing->event_types ?? [])->map(fn ($value) => EventTypes::label($value))->values()->all(),
                'views_count' => $listing->views_count,
            ])->values(),
            'max' => self::MAX,
        ]);
    }
}
