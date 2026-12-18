<?php

namespace App\Http\Controllers\Administration\Subscriptions;

use App\Http\Controllers\Controller;
use App\Models\DatePromotion;
use App\Models\PlanRequest;
use App\Models\PlusOrder;
use App\Models\ProviderSubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    /** How close the end date must be for a subscription to count as "expiring". */
    private const EXPIRING_DAYS = 7;

    public function __invoke(Request $request): Response
    {
        $status = $request->string('status', 'all')->toString();
        $plan = $request->integer('plan') ?: null;
        $search = $request->string('search')->toString();

        // Plan and search apply to the list and to the counts on the status tabs.
        $filtered = fn (): Builder => ProviderSubscription::query()
            ->when($plan, fn ($query) => $query->where('subscription_plan_id', $plan))
            ->when($search !== '', fn ($query) => $query->whereHas('providerProfile', fn ($query) => $query
                ->where(fn ($query) => $query->where('company_name', 'like', "%{$search}%")->orWhere('cui', 'like', "%{$search}%"))));

        $subscriptions = $filtered()
            ->with(['plan:id,name,price,yearly_price,currency', 'providerProfile:id,company_name,cui'])
            ->when($status === 'expiring', fn ($query) => $this->expiring($query))
            ->when(! in_array($status, ['all', 'expiring'], true), fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ProviderSubscription $subscription) => [
                ...$subscription->toAdminArray(),
                ...$this->period($subscription),
                'price' => $subscription->plan?->priceFor($subscription->billing_period),
                'currency' => $subscription->plan?->currency,
                'provider' => $subscription->providerProfile?->only(['id', 'company_name', 'cui']),
            ]);

        $counts = $filtered()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('Administration/Subscriptions/Index', [
            'subscriptions' => $subscriptions,
            'filters' => ['status' => $status, 'plan' => $plan, 'search' => $search],
            'plans' => SubscriptionPlan::orderBy('position')->get(['id', 'name']),
            'counts' => [
                ...$counts,
                'all' => $counts->sum(),
                'expiring' => $this->expiring($filtered())->count(),
            ],
            'stats' => $this->stats(),
            'plusOrders' => PlusOrder::pending()->with('user:id,name,email')->oldest()->get()
                ->map(fn (PlusOrder $order) => [
                    ...$order->summary(),
                    'client' => $order->user->only(['name', 'email']),
                ]),
            'promotionRequests' => DatePromotion::pending()
                ->with(['listing:id,title', 'providerProfile:id,company_name'])
                ->oldest()
                ->get()
                ->map(fn (DatePromotion $promotion) => [
                    ...$promotion->summary(),
                    'provider' => $promotion->providerProfile?->only(['id', 'company_name']),
                ]),
            // Waiting for staff to see the transfer in the bank account, oldest first.
            'planRequests' => PlanRequest::pending()
                ->with(['plan:id,name', 'providerProfile:id,company_name,cui'])
                ->oldest()
                ->get()
                ->map(fn (PlanRequest $planRequest) => [
                    ...$planRequest->summary(),
                    'provider' => $planRequest->providerProfile?->only(['id', 'company_name', 'cui']),
                ]),
        ]);
    }

    /** Platform-wide figures, independent of the filters. */
    private function stats(): array
    {
        $paying = ProviderSubscription::query()
            ->running()
            ->join('subscription_plans', 'subscription_plans.id', '=', 'provider_subscriptions.subscription_plan_id')
            ->where('subscription_plans.price', '>', 0);

        return [
            'active' => ProviderSubscription::query()->running()->where('status', 'active')->count(),
            'paying' => (clone $paying)->count(),
            // A yearly subscription counts a twelfth of its year.
            'monthly_value' => round((float) $paying->sum(DB::raw(
                "case when provider_subscriptions.billing_period = 'yearly' then coalesce(subscription_plans.yearly_price, subscription_plans.price) / 12.0 else subscription_plans.price end"
            )), 2),
            'expiring' => $this->expiring(ProviderSubscription::query())->count(),
            'past_due' => ProviderSubscription::query()->where('status', 'past_due')->count(),
        ];
    }

    private function expiring(Builder $query): Builder
    {
        return $query->whereIn('status', ['active', 'past_due'])
            ->whereBetween('ends_at', [now(), now()->addDays(self::EXPIRING_DAYS)]);
    }

    /** Days left and share of the period already used, for running subscriptions with an end date. */
    private function period(ProviderSubscription $subscription): array
    {
        $start = $subscription->starts_at;
        $end = $subscription->ends_at;

        if (! $subscription->isOpen() || ! $end || $end->isPast()) {
            return ['days_left' => null, 'progress' => null];
        }

        $total = $start?->diffInSeconds($end) ?? 0;

        return [
            'days_left' => (int) ceil(now()->diffInDays($end)),
            'progress' => $total > 0 ? (int) round(min(100, max(0, $start->diffInSeconds(now()) / $total * 100))) : null,
        ];
    }
}
