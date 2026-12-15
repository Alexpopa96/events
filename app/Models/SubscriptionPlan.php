<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'yearly_price',
        'currency',
        'billing_period',
        'max_listings',
        'max_photos_per_listing',
        'max_videos_per_listing',
        'max_service_counties',
        'allows_featured_placement',
        'features',
        'stripe_price_id',
        'position',
        'is_active',
        'is_highlighted',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'yearly_price' => 'decimal:2',
            'allows_featured_placement' => 'boolean',
            'features' => 'array',
            'is_active' => 'boolean',
            'is_highlighted' => 'boolean',
        ];
    }

    public function providerSubscriptions(): HasMany
    {
        return $this->hasMany(ProviderSubscription::class);
    }

    /**
     * Puts first the rows of providers whose current plan includes priority placement, and marks with
     * `is_promoted` those who pay for it, so the pages can disclose the paid position.
     * Follows ProviderProfile::activePlan(): the newest running subscription, else the free plan.
     */
    public static function orderByPriority(Builder $query, string $providerColumn): Builder
    {
        $running = fn (string $value) => ProviderSubscription::query()
            ->running()
            ->join('subscription_plans', 'subscription_plans.id', '=', 'provider_subscriptions.subscription_plan_id')
            ->whereColumn('provider_subscriptions.provider_profile_id', $providerColumn)
            ->orderByDesc('provider_subscriptions.id')
            ->limit(1)
            ->selectRaw($value);

        $priority = $running('subscription_plans.allows_featured_placement');
        $paid = $running('case when subscription_plans.allows_featured_placement = 1 and subscription_plans.price > 0 then 1 else 0 end');
        $default = self::query()->where('slug', 'gratuit')->limit(1)->select('allows_featured_placement');

        if ($query->getQuery()->columns === null) {
            $query->select($query->getModel()->qualifyColumn('*'));
        }

        return $query
            ->selectRaw("coalesce(({$paid->toSql()}), 0) as is_promoted", $paid->getBindings())
            ->orderByRaw(
                "coalesce(({$priority->toSql()}), ({$default->toSql()}), 0) desc",
                [...$priority->getBindings(), ...$default->getBindings()],
            );
    }

    /** Providers whose limits this plan currently governs. */
    public function providers(): Builder
    {
        return ProviderProfile::query()->where(fn (Builder $query) => $query
            ->whereHas('currentSubscription', fn (Builder $subscription) => $subscription->where('subscription_plan_id', $this->id))
            ->when($this->isDefault(), fn (Builder $query) => $query->orWhereDoesntHave('currentSubscription')));
    }

    /** The free tier providers fall back to when they have no subscription. */
    public function isDefault(): bool
    {
        return $this->slug === 'gratuit';
    }

    public function isFree(): bool
    {
        return (float) $this->price === 0.0;
    }

    /** Whether the plan can be paid for by the year. */
    public function hasYearly(): bool
    {
        return ! $this->isFree() && (float) $this->yearly_price > 0;
    }

    /**
     * What one period costs, VAT included. A plan without a yearly price charges its one price,
     * which is how plans set up as "yearly" before this existed still bill.
     */
    public function priceFor(string $period): float
    {
        return $period === 'yearly' ? (float) ($this->yearly_price ?? $this->price) : (float) $this->price;
    }

    /** How much cheaper the year is than twelve months, in percent. */
    public function yearlySavingsPercent(): ?int
    {
        return $this->hasYearly() && (float) $this->price > 0
            ? max(0, (int) round((1 - (float) $this->yearly_price / ((float) $this->price * 12)) * 100))
            : null;
    }

    /**
     * Shape exposed on public pages (homepage teaser, pricing page).
     */
    public function toPublicArray(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => (float) $this->price,
            'yearly_price' => $this->hasYearly() ? (float) $this->yearly_price : null,
            'yearly_savings_percent' => $this->yearlySavingsPercent(),
            'currency' => $this->currency,
            'features' => $this->features ?? [],
            'max_listings' => $this->max_listings,
            'max_photos_per_listing' => $this->max_photos_per_listing,
            'max_videos_per_listing' => $this->max_videos_per_listing,
            'max_service_counties' => $this->max_service_counties,
            'allows_featured_placement' => $this->allows_featured_placement,
            'is_highlighted' => (bool) $this->is_highlighted,
        ];
    }
}
