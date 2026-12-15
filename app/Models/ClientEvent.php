<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** The event a client is organising: drives what they see first and what they are told about. */
class ClientEvent extends Model
{
    public const GUEST_COUNTS = ['Sub 50', '50 - 100', '100 - 200', 'Peste 200'];

    public const BUDGET_TIERS = ['economic', 'echilibrat', 'premium'];

    public const PRIORITIES = ['price', 'reviews', 'availability'];

    public const FREQUENCIES = ['daily', 'weekly', 'never'];

    protected $fillable = [
        'user_id',
        'event_type',
        'event_date',
        'date_precision',
        'county_id',
        'locality_id',
        'guest_count',
        'category_ids',
        'budget_tier',
        'priority',
        'notify_frequency',
        'completed_at',
        'last_notified_at',
        'reminded_months',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'category_ids' => 'array',
            'completed_at' => 'datetime',
            'last_notified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }

    /** The last day the event can still fall on. */
    public function lastPossibleDay(): ?Carbon
    {
        if (! $this->event_date) {
            return null;
        }

        return $this->date_precision === 'month' ? $this->event_date->copy()->endOfMonth() : $this->event_date;
    }

    public function isPast(): bool
    {
        return (bool) $this->lastPossibleDay()?->lt(today());
    }

    /** The exact, still upcoming date: the only one availability can be checked against. */
    public function upcomingDay(): ?string
    {
        return $this->date_precision === 'day' && ! $this->isPast() ? $this->event_date?->toDateString() : null;
    }

    public function daysLeft(): ?int
    {
        return $this->event_date && ! $this->isPast()
            ? max(0, (int) today()->diffInDays($this->event_date))
            : null;
    }
}
