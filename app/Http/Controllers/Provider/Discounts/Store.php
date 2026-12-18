<?php

namespace App\Http\Controllers\Provider\Discounts;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Store extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $profile = $request->user()->providerProfile;
        [$attributes, $listingIds] = DiscountData::from($request, $profile);

        DB::transaction(fn () => $profile->discounts()->create($attributes)->listings()->sync($listingIds));

        return back()->with('success', ['message' => 'Promoția a fost adăugată.']);
    }
}
