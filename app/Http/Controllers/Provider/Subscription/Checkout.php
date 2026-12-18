<?php

namespace App\Http\Controllers\Provider\Subscription;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Support\Billing;
use App\Support\InvoiceSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Checkout extends Controller
{
    public function __invoke(Request $request, SubscriptionPlan $plan): Response|RedirectResponse
    {
        abort_unless($plan->is_active, 404);

        $profile = $request->user()->providerProfile;
        $current = $profile->currentSubscription;

        // The year only when the plan is sold that way; anything else is the month.
        $period = $request->query('perioada') === 'anual' && $plan->hasYearly() ? 'yearly' : 'monthly';

        // Nothing to pay for the free plan or the one already running for this period.
        if ($plan->isFree() || ($current?->status === 'active' && $current->subscription_plan_id === $plan->id && $current->billing_period === $period)) {
            return redirect()->route('provider.subscription.index');
        }

        $price = $plan->priceFor($period);
        $vatRate = (float) InvoiceSettings::all()['vat_rate'];

        return Inertia::render('Provider/Subscription/Checkout', [
            'plan' => [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => $price,
                'currency' => $plan->currency,
                'billing_period' => $period,
                'features' => $plan->features ?? [],
                'max_listings' => $plan->max_listings,
            ],
            // Both prices, so the page can offer the switch between paying by the month and by the year.
            'prices' => [
                'monthly' => $plan->priceFor('monthly'),
                'yearly' => $plan->hasYearly() ? $plan->priceFor('yearly') : null,
                'savings' => $plan->yearlySavingsPercent(),
            ],
            'savedCard' => Billing::isSimulated() ? $profile->paymentCard?->summary() : null,
            // The price is VAT inclusive, split the same way as on the invoice.
            'vat' => ['rate' => $vatRate, 'amount' => round($price * $vatRate / (100 + $vatRate), 2)],
            'billing' => ['mode' => Billing::mode(), 'bank' => Index::bankDetails()],
            'pendingRequest' => $profile->planRequests()->pending()->where('subscription_plan_id', $plan->id)->where('billing_period', $period)->with('plan')->first()?->summary(),
            'currentPlanName' => $profile->activePlan()?->name,
            'publishedCount' => $profile->listings()->where('status', 'published')->count(),
        ]);
    }
}
