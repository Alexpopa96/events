<?php

namespace App\Http\Controllers\Provider\Promotions;

use App\Http\Controllers\Controller;
use App\Models\DatePromotion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Destroy extends Controller
{
    /** Only an unpaid request can be withdrawn. */
    public function __invoke(Request $request, DatePromotion $promotion): RedirectResponse
    {
        abort_unless($promotion->provider_profile_id === $request->user()->providerProfile->id, 403);
        abort_unless($promotion->isPending(), 409, 'Cererea a fost deja tratată.');

        $promotion->update(['status' => DatePromotion::CANCELED, 'decided_at' => now()]);

        return back()->with('success', ['message' => 'Cererea de promovare a fost anulată.']);
    }
}
