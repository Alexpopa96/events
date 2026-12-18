<?php

namespace App\Http\Controllers\Provider\Offers;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\QuoteRequest;
use App\Notifications\OfferReceived;
use App\Support\Offers\OfferData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * A provider sends (or, called again, edits) their one offer for a lead.
 */
class Store extends Controller
{
    public function __invoke(Request $request, QuoteRequest $lead): RedirectResponse
    {
        $profile = $request->user()->providerProfile;

        abort_unless($lead->status === 'open', 404);
        // A request sent to one provider is nobody else's to answer.
        abort_if($lead->provider_profile_id && $lead->provider_profile_id !== $profile->id, 404);

        $existing = Offer::where('quote_request_id', $lead->id)->where('provider_profile_id', $profile->id)->first();

        // Only requests in the provider's category and area; one already answered stays editable.
        abort_unless($existing || QuoteRequest::visibleTo($profile)->whereKey($lead->id)->exists(), 404);
        abort_if($existing && ! $existing->isEditable(), 403, 'Această ofertă nu mai poate fi modificată.');

        $data = OfferData::validate($request, $lead, $profile);
        // To the client, an offer sent again after being withdrawn is a new one, not an edit.
        $updated = $existing && $existing->status !== Offer::WITHDRAWN;

        [$offer, $revision] = DB::transaction(function () use ($lead, $profile, $data) {
            $offer = Offer::updateOrCreate(
                ['quote_request_id' => $lead->id, 'provider_profile_id' => $profile->id],
                [...$data, 'status' => Offer::SENT, 'viewed_at' => null, 'responded_at' => null]
            );

            return [$offer, $offer->recordRevision()];
        });

        if ($lead->user_id) {
            $lead->user->notify(new OfferReceived($offer->load(['quoteRequest', 'providerProfile']), updated: $updated, revision: $revision));
        }

        return back()->with('success', ['message' => $updated ? 'Oferta a fost actualizată.' : 'Oferta a fost trimisă.']);
    }
}
