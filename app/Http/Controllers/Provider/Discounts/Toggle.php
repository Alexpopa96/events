<?php

namespace App\Http\Controllers\Provider\Discounts;

use App\Http\Controllers\Controller;
use App\Models\ListingDiscount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Toggle extends Controller
{
    public function __invoke(Request $request, ListingDiscount $discount): RedirectResponse
    {
        abort_unless($discount->provider_profile_id === $request->user()->providerProfile->id, 404);

        $discount->update(['is_active' => ! $discount->is_active]);

        return back()->with('success', ['message' => $discount->is_active ? 'Promoția a fost pornită.' : 'Promoția a fost oprită.']);
    }
}
