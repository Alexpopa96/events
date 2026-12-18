<?php

namespace App\Http\Controllers\QuoteRequests\Offers;

use App\Http\Controllers\Controller;
use App\Models\AvailabilityBlock;
use App\Models\Offer;
use App\Notifications\OfferAccepted;
use App\Notifications\OfferDeclined;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Accept extends Controller
{
    public function __invoke(Request $request, Offer $offer): RedirectResponse
    {
        $quoteRequest = $offer->quoteRequest;

        abort_unless($quoteRequest->user_id === $request->user()->id, 403);
        abort_unless($offer->isAwaitingAnswer(), 403, 'Această ofertă nu mai este disponibilă.');

        $others = $quoteRequest->offers()
            ->where('id', '!=', $offer->id)
            ->whereIn('status', Offer::OPEN_STATUSES)
            ->with('providerProfile.user')
            ->get();

        DB::transaction(function () use ($offer, $quoteRequest, $others) {
            $offer->update(['status' => Offer::ACCEPTED, 'responded_at' => now()]);
            $others->each->update(['status' => Offer::DECLINED, 'responded_at' => now()]);
            $quoteRequest->update(['status' => 'closed']);

            // The calendar of the booked service reflects the confirmed booking automatically.
            // firstOrCreate leaves an existing block (e.g. one they set by hand) alone.
            // The client accepts the proposal, so its date wins over the one first requested.
            $date = $offer->event_date ?? $quoteRequest->event_date;

            if ($date) {
                foreach ($this->bookedListingIds($offer) as $listingId) {
                    AvailabilityBlock::firstOrCreate(
                        ['listing_id' => $listingId, 'date' => $date->toDateString()],
                        ['provider_profile_id' => $offer->provider_profile_id, 'source' => AvailabilityBlock::OFFER, 'offer_id' => $offer->id, 'note' => $quoteRequest->title]
                    );
                }
            }
        });

        $offer->providerProfile->user->notify(new OfferAccepted($offer->load('quoteRequest')));

        $others->each(fn (Offer $other) => $other->providerProfile->user->notify(new OfferDeclined($other->load('quoteRequest'), chosenAnother: true)));

        return back()->with('success', ['message' => 'Ai acceptat oferta. Furnizorul a fost notificat și te va contacta.']);
    }

    /**
     * The offer's listing. An offer not tied to one books the provider's listings in the requested
     * category, or all of them when none matches.
     *
     * @return array<int, int>
     */
    private function bookedListingIds(Offer $offer): array
    {
        if ($offer->listing_id) {
            return [$offer->listing_id];
        }

        $listings = $offer->providerProfile->listings()->get(['id', 'category_id']);
        $matching = $listings->where('category_id', $offer->quoteRequest->category_id);

        return ($matching->isNotEmpty() ? $matching : $listings)->pluck('id')->all();
    }
}
