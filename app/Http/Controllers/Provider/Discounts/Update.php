<?php

namespace App\Http\Controllers\Provider\Discounts;

use App\Http\Controllers\Controller;
use App\Models\ListingDiscount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Update extends Controller
{
    public function __invoke(Request $request, ListingDiscount $discount): RedirectResponse
    {
        $profile = $request->user()->providerProfile;
        abort_unless($discount->provider_profile_id === $profile->id, 404);

        [$attributes, $listingIds] = DiscountData::from($request, $profile);

        DB::transaction(function () use ($discount, $attributes, $listingIds) {
            $discount->update($attributes);
            $discount->listings()->sync($listingIds);
        });

        return back()->with('success', ['message' => 'Promoția a fost salvată.']);
    }
}
