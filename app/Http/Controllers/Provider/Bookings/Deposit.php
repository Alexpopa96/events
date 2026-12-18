<?php

namespace App\Http\Controllers\Provider\Bookings;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The provider records that the advance arrived, or takes the record back. */
class Deposit extends Controller
{
    public function __invoke(Request $request, Offer $offer): RedirectResponse
    {
        abort_unless($offer->provider_profile_id === $request->user()->providerProfile->id, 404);
        abort_unless($offer->status === Offer::ACCEPTED && $offer->depositAmount() > 0, 403);

        $paid = $request->validate(['paid' => ['required', 'boolean']])['paid'];

        $offer->update(['deposit_paid_at' => $paid ? ($offer->deposit_paid_at ?? now()) : null]);

        return back()->with('success', ['message' => $paid ? 'Avansul a fost marcat ca primit.' : 'Avansul a fost marcat ca neprimit.']);
    }
}
