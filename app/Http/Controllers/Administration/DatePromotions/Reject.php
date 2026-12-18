<?php

namespace App\Http\Controllers\Administration\DatePromotions;

use App\Http\Controllers\Controller;
use App\Models\DatePromotion;
use App\Notifications\DatePromotionDecided;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Reject extends Controller
{
    public function __invoke(Request $request, DatePromotion $promotion): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        abort_unless($promotion->isPending(), 409, 'Cererea a fost deja tratată.');

        $promotion->update([
            'status' => DatePromotion::REJECTED,
            'note' => $data['note'] ?? null,
            'decided_at' => now(),
            'decided_by' => $request->user()->id,
        ]);

        $promotion->providerProfile->user->notify(new DatePromotionDecided($promotion->load('listing')));

        return back()->with('success', ['message' => 'Cererea a fost respinsă.']);
    }
}
