<?php

namespace App\Http\Controllers\Administration\DatePromotions;

use App\Http\Controllers\Controller;
use App\Models\DatePromotion;
use App\Notifications\DatePromotionDecided;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Confirm extends Controller
{
    public function __invoke(Request $request, DatePromotion $promotion): RedirectResponse
    {
        $error = DB::transaction(function () use ($request, $promotion) {
            // Locked, so two staff members confirming at once don't invoice it twice.
            $locked = DatePromotion::whereKey($promotion->id)->lockForUpdate()->first();

            $error = match (true) {
                ! $locked->isPending() => 'Cererea a fost deja tratată.',
                $locked->date->lt(today()) => 'Ziua a trecut. Respinge cererea și returnează banii.',
                $locked->isDayTaken() => 'Ziua a fost ocupată între timp. Respinge cererea și returnează banii.',
                default => null,
            };

            if (! $error) {
                $locked->activate($request->user()->id);
            }

            return $error;
        });

        if ($error) {
            return back()->with('error', ['message' => $error]);
        }

        $promotion->providerProfile->user->notify(new DatePromotionDecided($promotion->fresh('listing')));

        return back()->with('success', ['message' => "Promovarea {$promotion->reference} este activă."]);
    }
}
