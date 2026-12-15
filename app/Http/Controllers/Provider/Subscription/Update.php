<?php

namespace App\Http\Controllers\Provider\Subscription;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class Update extends Controller
{
    /** Only the free plan is switched to directly; a paid one goes through the payment page first. */
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subscription_plan_id' => ['required', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['subscription_plan_id']);

        if (! $plan->isFree()) {
            return redirect()->route('provider.subscription.checkout', $plan);
        }

        $switched = $request->user()->providerProfile->switchToPlan($plan);
        $response = redirect()->route('provider.subscription.index');

        return $switched ? $response->with('success', ['message' => "Ai trecut pe planul {$plan->name}."]) : $response;
    }
}
