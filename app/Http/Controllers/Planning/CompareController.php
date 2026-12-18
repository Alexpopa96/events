<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\QuoteRequest;
use App\Models\Review;
use App\Support\Offers\OfferChanges;
use App\Support\Planning\PlanningEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The offers of one request side by side. */
class CompareController extends Controller
{
    public function __invoke(Request $request, QuoteRequest $quoteRequest): Response
    {
        $user = $request->user();
        $isAuthor = $quoteRequest->user_id === $user->id;

        abort_unless($isAuthor || PlanningEvent::accessible($user)->whereKey($quoteRequest->client_event_id)->exists(), 403);

        if ($isAuthor) {
            $quoteRequest->offers()->where('status', Offer::SENT)->update(['status' => Offer::VIEWED, 'viewed_at' => now()]);
        }

        $offers = $quoteRequest->offers()
            ->where('status', '!=', Offer::WITHDRAWN)
            ->with(['providerProfile:id,company_name,slug,logo_path', 'revisions'])
            ->orderBy('price')
            ->get();

        $ratings = Review::approved()
            ->whereIn('provider_profile_id', $offers->pluck('provider_profile_id'))
            ->groupBy('provider_profile_id')
            ->selectRaw('provider_profile_id, AVG(rating) as average, COUNT(*) as total')
            ->get()
            ->keyBy('provider_profile_id');

        return Inertia::render('Client/Planning/Compare', [
            'quoteRequest' => [
                'id' => $quoteRequest->id,
                'title' => $quoteRequest->title ?: $quoteRequest->category->name,
            ],
            'isAuthor' => $isAuthor,
            'offers' => $offers->map(fn (Offer $offer) => [
                'id' => $offer->id,
                'status' => $offer->effectiveStatus(),
                'company' => $offer->providerProfile->company_name,
                'slug' => $offer->providerProfile->slug,
                'logo_url' => $offer->providerProfile->logoUrl(),
                'price' => $offer->price,
                'deposit' => $offer->depositAmount(),
                'includes' => $offer->includes ?? [],
                'items' => $offer->items ?? [],
                'deposit_paid' => $offer->deposit_paid_at !== null,
                'changes' => OfferChanges::between($quoteRequest, $offer),
                'previous_price' => $offer->revisions->count() > 1 ? $offer->revisions->slice(-2, 1)->first()->price : null,
                'message' => $offer->message,
                'valid_until' => $offer->valid_until->format('d.m.Y'),
                'event_date' => $offer->event_date?->format('d.m.Y'),
                'rating' => isset($ratings[$offer->provider_profile_id]) ? round((float) $ratings[$offer->provider_profile_id]->average, 1) : null,
                'reviews' => (int) ($ratings[$offer->provider_profile_id]->total ?? 0),
            ]),
        ]);
    }
}
