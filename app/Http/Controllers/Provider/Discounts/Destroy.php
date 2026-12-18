<?php

namespace App\Http\Controllers\Provider\Discounts;

use App\Http\Controllers\Controller;
use App\Models\ListingDiscount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Destroy extends Controller
{
    public function __invoke(Request $request, ListingDiscount $discount): RedirectResponse
    {
        abort_unless($discount->provider_profile_id === $request->user()->providerProfile->id, 404);

        $discount->delete();

        return back()->with('success', ['message' => 'Promoția a fost ștearsă.']);
    }
}
