<?php

namespace App\Http\Controllers\Provider\Offers;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\QuoteRequest;
use App\Support\Offers\OfferData;
use App\Support\Offers\OfferPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The page where a provider writes, or follows up on, their offer for one request. */
class Create extends Controller
{
    public function __invoke(Request $request, QuoteRequest $lead): Response
    {
        $profile = $request->user()->providerProfile;

        $offer = Offer::with('revisions')
            ->where('quote_request_id', $lead->id)
            ->where('provider_profile_id', $profile->id)
            ->first();

        // An offer already made stays readable after the request is closed.
        abort_unless($offer || QuoteRequest::visibleTo($profile)->whereKey($lead->id)->exists(), 404);

        return Inertia::render('Provider/Offers/Create', [
            'lead' => [
                'id' => $lead->id,
                'name' => $lead->name,
                'category' => $lead->category->name,
                'is_open' => $lead->status === 'open',
                'event_date' => $lead->event_date?->format('d.m.Y'),
                'event_date_iso' => $lead->event_date?->toDateString(),
                'city' => $lead->city,
                'county' => $lead->county,
                'guest_count' => $lead->guest_count,
                'budget_range' => $lead->budget_range,
                'offer_listings' => OfferData::listingsFor($profile, $lead)->map->only(['id', 'title', 'deposit_type', 'deposit_value'])->values(),
                'offer' => OfferPresenter::forProvider($offer),
            ],
        ]);
    }
}
