<?php

namespace App\Http\Controllers\Provider\Promotions;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\DatePromotion;
use App\Models\User;
use App\Notifications\NewDatePromotion;
use App\Support\Billing;
use App\Support\PromotionSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Store extends Controller
{
    /** Paid like a plan: by bank transfer, confirmed by staff (at once in simulated mode). */
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'listing_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:'.today()->addMonths(18)->toDateString()],
        ], [
            'date.required' => 'Alege o zi.',
            'date.after_or_equal' => 'Ziua a trecut deja.',
            'date.before_or_equal' => 'Poți promova zile din următoarele 18 luni.',
        ]);

        $profile = $request->user()->providerProfile;
        $listing = $profile->listings()->publiclyVisible()->find($data['listing_id']);

        if (! $listing) {
            throw ValidationException::withMessages(['listing_id' => 'Poți promova doar un anunț publicat.']);
        }

        $settings = PromotionSettings::all();

        $promotion = DB::transaction(function () use ($profile, $listing, $data, $settings) {
            // Locked, so two providers can't both take the last slot.
            Category::whereKey($listing->category_id)->lockForUpdate()->first();

            $sameDay = fn () => DatePromotion::holdingSlot()->whereDate('date', $data['date']);

            $error = match (true) {
                $listing->availabilityBlocks()->whereDate('date', $data['date'])->exists() => 'Ziua este ocupată în calendarul acestui anunț.',
                $sameDay()->where('listing_id', $listing->id)->exists() => 'Ai deja o promovare pentru această zi.',
                DatePromotion::slotsTaken($listing, $data['date']) >= $settings['max_slots'] => 'Toate locurile promovate pentru această zi, în categoria și județul tău, sunt ocupate.',
                default => null,
            };

            if ($error) {
                throw ValidationException::withMessages(['date' => $error]);
            }

            return DatePromotion::create([
                'provider_profile_id' => $profile->id,
                'listing_id' => $listing->id,
                'date' => $data['date'],
                'amount' => $settings['price'],
                'currency' => 'RON',
            ]);
        });

        if (Billing::isSimulated()) {
            $promotion->activate();

            return back()->with('success', ['message' => 'Plată reușită. Ziua este promovată.']);
        }

        User::role('admin')->get()->each->notify(new NewDatePromotion($promotion->load(['providerProfile', 'listing'])));

        return back()->with('success', ['message' => 'Cererea a fost trimisă. Promovarea pornește după ce confirmăm transferul.']);
    }
}
