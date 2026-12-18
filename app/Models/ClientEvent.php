<?php

namespace App\Models;

use App\Support\EventTypes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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
        'name',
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
        'budget_total',
        'checklist_type',
        'invitation',
        'plus_at',
        'menu_options',
        'album_token',
        'album_shared',
        'invitation_design_id',
        'invitation_public_token',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'category_ids' => 'array',
            'completed_at' => 'datetime',
            'invitation' => 'array',
            'plus_at' => 'datetime',
            'menu_options' => 'array',
            'album_shared' => 'boolean',
            'budget_total' => 'integer',
            'last_notified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (self $event) {
            User::whereKey($event->user_id)->update(['current_client_event_id' => $event->id]);

            // Requests sent before there was any event belong to the first one.
            if (self::where('user_id', $event->user_id)->count() === 1) {
                QuoteRequest::where('user_id', $event->user_id)->whereNull('client_event_id')->update(['client_event_id' => $event->id]);
            }
        });
    }

    /** What the client calls it in the list of their events. */
    public function label(): string
    {
        return $this->name ?: ($this->event_type ? EventTypes::label($this->event_type) : 'Eveniment nou');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(EventExpense::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(EventGuest::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(EventMember::class);
    }

    public function tables(): HasMany
    {
        return $this->hasMany(EventTable::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(EventPhoto::class);
    }

    public function plusOrders(): HasMany
    {
        return $this->hasMany(PlusOrder::class);
    }

    public function invitationDesign(): BelongsTo
    {
        return $this->belongsTo(InvitationDesign::class);
    }

    public function invitationOrders(): HasMany
    {
        return $this->hasMany(InvitationOrder::class);
    }

    public function ownsDesign(InvitationDesign $design): bool
    {
        return $design->isFree()
            || $this->invitationOrders()->where('invitation_design_id', $design->id)->where('status', InvitationOrder::CONFIRMED)->exists();
    }

    /** What the guests see: the chosen design once owned, otherwise the last one paid for. */
    public function activeDesign(): ?InvitationDesign
    {
        $chosen = $this->invitationDesign;

        if ($chosen && $this->ownsDesign($chosen)) {
            return $chosen;
        }

        return $this->invitationOrders()->where('status', InvitationOrder::CONFIRMED)->latest('decided_at')->first()?->design;
    }

    public function hasPlus(): bool
    {
        return $this->plus_at !== null;
    }

    /** The owner and everyone who joined: their requests and offers make up the event. */
    public function participantIds(): array
    {
        return [$this->user_id, ...$this->members()->whereNotNull('accepted_at')->pluck('user_id')->all()];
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
