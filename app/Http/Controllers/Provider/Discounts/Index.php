<?php

namespace App\Http\Controllers\Provider\Discounts;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\ListingDiscount;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    public function __invoke(Request $request): Response
    {
        $profile = $request->user()->providerProfile;

        return Inertia::render('Provider/Discounts/Index', [
            'listings' => $profile->listings()->where('status', '!=', 'archived')->orderBy('title')
                ->with(['media' => fn ($query) => $query->where('type', '!=', 'video')->reorder()->orderByDesc('is_cover')->orderBy('position')])
                ->get()
                ->map(fn (Listing $listing) => [
                    'id' => $listing->id,
                    'title' => $listing->title,
                    'price_from' => $listing->price_from,
                    'price_type' => $listing->price_type,
                    'cover_url' => $listing->media->first() ? "/storage/{$listing->media->first()->path}" : null,
                ]),
            'discounts' => $profile->discounts()->with('listings:id,title')->latest('id')->get()
                ->map(fn (ListingDiscount $discount) => [
                    ...$discount->summary(),
                    'is_active' => $discount->is_active,
                    'status' => $discount->status(),
                    'listings' => $discount->listings->map(fn ($listing) => ['id' => $listing->id, 'title' => $listing->title]),
                ]),
        ]);
    }
}
