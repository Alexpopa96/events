<?php

namespace App\Http\Controllers\Administration\SubscriptionPlans;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Update extends Controller
{
    public function __invoke(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999'],
            'yearly_price' => ['nullable', 'numeric', 'gt:0', 'max:999999', function (string $attribute, mixed $value, Closure $fail) use ($request) {
                if ($value !== null && (float) $value >= (float) $request->input('price') * 12) {
                    $fail('Prețul anual trebuie să fie mai mic decât 12 luni la prețul lunar.');
                }
            }],
            'max_service_counties' => ['nullable', 'integer', 'min:1', 'max:42'],
            'max_listings' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'max_photos_per_listing' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'max_videos_per_listing' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'allows_featured_placement' => ['required', 'boolean'],
            'features' => ['present', 'array', 'max:12'],
            'features.*' => ['required', 'string', 'max:120'],
            'position' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['required', 'boolean'],
            'is_highlighted' => ['required', 'boolean'],
        ], [
            'required' => 'Câmpul este obligatoriu.',
            'numeric' => 'Introdu un număr.',
            'integer' => 'Introdu un număr întreg.',
            'min' => 'Valoarea este prea mică.',
            'max' => 'Valoarea este prea mare.',
        ]);

        // Providers without a subscription fall back to this plan, so it
        // must stay available and free.
        if ($plan->isDefault()) {
            $data['is_active'] = true;
            $data['price'] = 0;
            $data['yearly_price'] = null;
        }

        // Only an available plan can be recommended, and only one at a time.
        $data['is_highlighted'] = $data['is_highlighted'] && $data['is_active'];

        DB::transaction(function () use ($plan, $data) {
            $plan->update($data);

            if ($plan->is_highlighted) {
                SubscriptionPlan::whereKeyNot($plan->id)->update(['is_highlighted' => false]);
            }

            // A new listing limit hides or brings back published listings right away.
            if ($plan->wasChanged('max_listings')) {
                $plan->providers()->chunkById(100, fn ($providers) => $providers->each->syncPlanVisibility());
            }
        });

        return redirect()
            ->route('administration.subscription-plans.index')
            ->with('success', ['message' => "Planul {$plan->name} a fost actualizat."]);
    }
}
