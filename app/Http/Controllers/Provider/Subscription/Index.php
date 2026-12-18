<?php

namespace App\Http\Controllers\Provider\Subscription;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Support\Billing;
use App\Support\InvoiceSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    /** Where a bank transfer goes, as set under "Setări platformă". */
    public static function bankDetails(): array
    {
        return collect(InvoiceSettings::all())->only(['name', 'cui', 'bank', 'iban'])->all();
    }

    public function __invoke(Request $request): Response
    {
        $profile = $request->user()->providerProfile;
        $profile->loadMissing(['currentSubscription.plan', 'invoices' => fn ($query) => $query->latest()]);

        $published = $profile->listings()->where('status', 'published');
        $endsAt = $profile->currentSubscription?->ends_at;

        return Inertia::render('Provider/Subscription/Index', [
            'currentPlanId' => $profile->activePlan()?->id,
            'pendingRequest' => $profile->pendingPlanRequest()->with('plan')->first()?->summary(),
            'bank' => self::bankDetails(),
            // Null when cards are not available at all, so the page leaves the block out.
            'cards' => Billing::isSimulated() ? ['saved' => $profile->paymentCard?->summary()] : null,
            'subscription' => $profile->currentSubscription ? [
                'status' => $profile->currentSubscription->status,
                'billing_period' => $profile->currentSubscription->billing_period,
                'ends_at' => $endsAt?->format('d.m.Y'),
                'days_left' => $endsAt ? max(0, (int) now()->startOfDay()->diffInDays($endsAt->copy()->startOfDay(), false)) : null,
            ] : null,
            'usage' => [
                'published' => (clone $published)->count(),
                'hidden' => (clone $published)->where('hidden_by_plan', true)->count(),
            ],
            'plans' => SubscriptionPlan::where('is_active', true)
                ->orderBy('position')
                ->get()
                ->map(fn ($plan) => [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'price' => (float) $plan->price,
                    'yearly_price' => $plan->hasYearly() ? (float) $plan->yearly_price : null,
                    'yearly_savings_percent' => $plan->yearlySavingsPercent(),
                    'currency' => $plan->currency,
                    'features' => $plan->features ?? [],
                    'max_listings' => $plan->max_listings,
                    'max_photos_per_listing' => $plan->max_photos_per_listing,
                    'max_videos_per_listing' => $plan->max_videos_per_listing,
                    'allows_featured_placement' => $plan->allows_featured_placement,
                    'is_highlighted' => $plan->is_highlighted,
                ]),
            'invoices' => $profile->invoices->map(fn ($invoice) => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'amount' => (float) $invoice->amount,
                'currency' => $invoice->currency,
                'status' => $invoice->status,
                'issued_at' => optional($invoice->issued_at)->format('d.m.Y'),
                'download_url' => route('provider.invoices.show', $invoice),
            ]),
        ]);
    }
}
