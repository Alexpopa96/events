<?php

namespace App\Http\Controllers\Administration\SubscriptionPlans;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Administration/SubscriptionPlans/Index', [
            'plans' => SubscriptionPlan::query()
                ->withCount(['providerSubscriptions as subscribers_count' => fn ($query) => $query->whereIn('status', ['active', 'past_due'])])
                ->orderBy('position')
                ->get()
                ->map(fn (SubscriptionPlan $plan) => [
                    ...$plan->toPublicArray(),
                    'id' => $plan->id,
                    'is_active' => $plan->is_active,
                    'subscribers_count' => $plan->subscribers_count,
                ]),
        ]);
    }
}
