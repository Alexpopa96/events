<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProviderSubscription extends Model
{
    protected $fillable = [
        'provider_profile_id',
        'subscription_plan_id',
        'status',
        'billing_period',
        'starts_at',
        'ends_at',
        'reminder_sent_at',
        'cancel_at_period_end',
        'stripe_customer_id',
        'stripe_subscription_id',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'cancel_at_period_end' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (ProviderSubscription $subscription) => $subscription->providerProfile?->syncPlanVisibility());
    }

    /** Not canceled and not past its end date, even before it is marked expired. */
    public function scopeRunning(Builder $query): void
    {
        $query->whereIn('provider_subscriptions.status', ['active', 'past_due'])
            ->where(fn (Builder $period) => $period->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Still the provider's running subscription, so it can be extended or canceled. */
    public function isOpen(): bool
    {
        return in_array($this->status, ['active', 'past_due'], true);
    }

    /**
     * Shape used by the administration screens.
     */
    public function toAdminArray(): array
    {
        return [
            'id' => $this->id,
            'plan_name' => $this->plan?->name,
            'billing_period' => $this->billing_period,
            'status' => $this->status,
            'is_open' => $this->isOpen(),
            'is_overdue' => $this->isOpen() && (bool) $this->ends_at?->isPast(),
            'starts_at' => $this->starts_at?->format('d.m.Y'),
            'ends_at' => $this->ends_at?->format('d.m.Y'),
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && (! $this->ends_at || $this->ends_at->isFuture());
    }
}
