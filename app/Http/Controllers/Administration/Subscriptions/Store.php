<?php

namespace App\Http\Controllers\Administration\Subscriptions;

use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Store extends Controller
{
    /**
     * Manually puts a provider on a plan, replacing whatever they have now.
     * An empty end date means the subscription doesn't expire.
     */
    public function __invoke(Request $request, ProviderProfile $provider): RedirectResponse
    {
        $data = $request->validate([
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'ends_at' => ['nullable', 'date_format:Y-m-d', 'after:today'],
        ], [
            'subscription_plan_id.required' => 'Alege un plan.',
            'ends_at.after' => 'Data de expirare trebuie să fie în viitor.',
        ]);

        $plan = SubscriptionPlan::findOrFail($data['subscription_plan_id']);

        DB::transaction(function () use ($provider, $plan, $data) {
            $provider->subscriptions()->whereIn('status', ['active', 'past_due'])->update(['status' => 'canceled']);

            $provider->subscriptions()->create([
                'subscription_plan_id' => $plan->id,
                'status' => 'active',
                'starts_at' => now(),
                'ends_at' => isset($data['ends_at']) ? Carbon::parse($data['ends_at'])->endOfDay() : null,
            ]);
        });

        return back()->with('success', ['message' => "{$provider->company_name} este acum pe planul {$plan->name}."]);
    }
}
