<?php

namespace App\Http\Controllers\Administration\Listings;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Notifications\ListingRejected;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Reject extends Controller
{
    /** Also used to take down a listing that is already public. */
    public function __invoke(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless(in_array($listing->status, ['pending_review', 'published'], true), 409, 'Anunțul nu poate fi respins.');

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $listing->update([
            'status' => 'rejected',
            'rejection_reason' => $data['reason'],
            'published_at' => null,
        ]);

        $listing->providerProfile->user->notify(new ListingRejected($listing, $data['reason']));

        return back()->with('success', ['message' => 'Anunțul a fost respins.']);
    }
}
