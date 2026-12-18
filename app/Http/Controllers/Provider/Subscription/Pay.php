<?php

namespace App\Http\Controllers\Provider\Subscription;

use App\Http\Controllers\Controller;
use App\Models\PlanRequest;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\NewPlanRequest;
use App\Support\Billing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class Pay extends Controller
{
    /**
     * By default the provider asks for the plan and pays by bank transfer; staff confirm the payment
     * and the plan starts then. Only in development (BILLING_MODE=simulated) does it start at once
     * with no money involved: a real processor would confirm the charge here, or through a webhook.
     */
    public function __invoke(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        abort_unless($plan->is_active && ! $plan->isFree(), 404);

        $data = $request->validate(['period' => ['nullable', Rule::in(['monthly', 'yearly'])]]);
        $period = $data['period'] ?? 'monthly';

        abort_if($period === 'yearly' && ! $plan->hasYearly(), 422, 'Planul nu se vinde anual.');

        $profile = $request->user()->providerProfile;
        $response = redirect()->route('provider.subscription.index');

        if (Billing::isSimulated()) {
            if ($request->boolean('saved_card') && ($profile->paymentCard?->declines() ?? true)) {
                return back()->withErrors(['card' => 'Cardul salvat a fost refuzat. Folosește alt card.']);
            }

            return $profile->switchToPlan($plan, $period)
                ? $response->with('success', ['message' => "Plată reușită. Planul {$plan->name} este activ."])
                : $response;
        }

        $current = $profile->currentSubscription;

        if ($current?->status === 'active' && $current->subscription_plan_id === $plan->id && $current->billing_period === $period) {
            return $response;
        }

        $planRequest = DB::transaction(function () use ($profile, $plan, $period) {
            $profile->newQuery()->whereKey($profile->id)->lockForUpdate()->first();

            $pending = $profile->planRequests()->pending()->get();

            // Asking again for the same plan and period keeps the reference already quoted in the transfer.
            if ($same = $pending->first(fn (PlanRequest $pending) => $pending->subscription_plan_id === $plan->id && $pending->billing_period === $period)) {
                return $same;
            }

            $profile->planRequests()->pending()->update(['status' => PlanRequest::CANCELED, 'decided_at' => now()]);

            return $profile->planRequests()->create([
                'subscription_plan_id' => $plan->id,
                'amount' => $plan->priceFor($period),
                'currency' => $plan->currency,
                'billing_period' => $period,
            ]);
        });

        if ($planRequest->wasRecentlyCreated) {
            User::role('admin')->get()->each->notify(new NewPlanRequest($planRequest->load(['providerProfile', 'plan'])));
        }

        return $response->with('success', [
            'message' => "Cererea pentru planul {$plan->name}".($period === 'yearly' ? ' (anual)' : '').' a fost trimisă. Planul pornește după ce confirmăm transferul.',
        ]);
    }
}
