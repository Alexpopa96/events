<?php

namespace App\Http\Controllers\Administration\SubscriptionPlans;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Inertia\Inertia;
use Inertia\Response;

class Edit extends Controller
{
    public function __invoke(SubscriptionPlan $plan): Response
    {
        $providers = $plan->providers()
            ->withCount(['listings as published_count' => fn ($query) => $query->where('status', 'published')])
            ->get(['id', 'company_name']);

        return Inertia::render('Administration/SubscriptionPlans/Edit', [
            'plan' => [
                ...$plan->toPublicArray(),
                'id' => $plan->id,
                'position' => $plan->position,
                'is_active' => $plan->is_active,
                'is_default' => $plan->isDefault(),
                'updated_at' => $plan->updated_at?->format('d.m.Y H:i'),
            ],
            'usage' => [
                'providers_count' => $providers->count(),
                // Published listings per provider, to preview the effect of a lower limit.
                'listing_counts' => $providers->pluck('published_count')->filter()->values(),
                'latest' => $providers->sortByDesc('id')->take(5)->map->only(['id', 'company_name'])->values(),
            ],
        ]);
    }
}
