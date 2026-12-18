<?php

namespace App\Http\Controllers\Listings;

use App\Http\Controllers\Controller;
use App\Support\PromotionStats;
use App\Models\Listing;
use App\Models\ListingEvent;
use App\Models\QuoteRequest;
use App\Notifications\DirectQuoteRequestReceived;
use App\Rules\RomanianPhone;
use App\Support\EventTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The request form on a listing / provider page: it reaches that provider only.
 */
class RequestQuote extends Controller
{
    public function __invoke(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->isPubliclyVisible(), 404);

        $user = $request->user();

        // Providers can't send requests to themselves.
        abort_if($listing->providerProfile->user_id === $user->id, 403);

        $request->merge(['guest_count' => $request->filled('guest_count') ? (string) $request->input('guest_count') : null]);

        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30', new RomanianPhone],
            'event_type' => ['nullable', 'string', Rule::in(EventTypes::values())],
            'event_date' => ['nullable', 'date', 'after:today'],
            // An exact number, or the range kept on the event ("100 - 200").
            'guest_count' => ['nullable', 'string', 'max:50'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $quoteRequest = QuoteRequest::create([
            ...$data,
            'provider_profile_id' => $listing->provider_profile_id,
            'listing_id' => $listing->id,
            'category_id' => $listing->category_id,
            'title' => Str::limit('Cerere pentru '.$listing->title, 147),
            'county_id' => $listing->county_id,
            'county' => $listing->county?->name,
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            // No moderation step: like a chat message, it only goes to the chosen provider.
            'status' => 'open',
        ]);

        ListingEvent::create([
            'provider_profile_id' => $listing->provider_profile_id,
            'listing_id' => $listing->id,
            'quote_request_id' => $quoteRequest->id,
            'user_id' => $user->id,
            'type' => 'contact_form_submit',
            'ip_hash' => hash('sha256', $request->ip()),
        ]);

        PromotionStats::contacted($request, $listing);

        $listing->providerProfile->user->notify(new DirectQuoteRequestReceived($quoteRequest));

        return back()->with('success', ['message' => 'Cererea ta a fost trimisă furnizorului. O găsești în „Cererile mele”.']);
    }
}
