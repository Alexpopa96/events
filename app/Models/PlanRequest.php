<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanRequest extends Model
{
    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const REJECTED = 'rejected';

    public const CANCELED = 'canceled';

    protected $fillable = [
        'provider_profile_id',
        'subscription_plan_id',
        'amount',
        'currency',
        'billing_period',
        'reference',
        'status',
        'note',
        'decided_at',
        'decided_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (PlanRequest $request) {
            $request->forceFill(['reference' => 'ABO-'.str_pad((string) $request->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
        });
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::PENDING);
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** Shape used by the provider and administration screens. */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'plan_name' => $this->plan?->name,
            'billing_period' => $this->billing_period,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'requested_at' => $this->created_at?->format('d.m.Y H:i'),
        ];
    }
}
