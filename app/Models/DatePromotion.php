<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** A listing pushed to the top for clients looking for one day the provider still has free. */
class DatePromotion extends Model
{
    public const PENDING = 'pending';

    public const ACTIVE = 'active';

    public const REJECTED = 'rejected';

    public const CANCELED = 'canceled';

    protected $fillable = [
        'provider_profile_id',
        'listing_id',
        'date',
        'amount',
        'currency',
        'reference',
        'status',
        'note',
        'decided_at',
        'decided_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'amount' => 'decimal:2',
            'decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (DatePromotion $promotion) {
            $promotion->forceFill(['reference' => 'PRO-'.str_pad((string) $promotion->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
        });
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** One row per person who was shown the promoted listing. */
    public function views(): HasMany
    {
        return $this->hasMany(DatePromotionView::class);
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::PENDING);
    }

    /** Pending or paid: what occupies a slot. */
    public function scopeHoldingSlot(Builder $query): void
    {
        $query->whereIn('status', [self::PENDING, self::ACTIVE]);
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->whereDate('date', '>=', today());
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** Slots already held that day in the listing's category and home county. */
    public static function slotsTaken(Listing $listing, string $date): int
    {
        return self::holdingSlot()
            ->whereDate('date', $date)
            ->whereHas('listing', fn (Builder $query) => $query
                ->where('category_id', $listing->category_id)
                ->where('county_id', $listing->county_id))
            ->count();
    }

    /** Whether the listing has the day taken in its calendar. */
    public function isDayTaken(): bool
    {
        return $this->listing->availabilityBlocks()->whereDate('date', $this->date)->exists();
    }

    /** The payment arrived: the promotion runs and is invoiced. */
    public function activate(?int $decidedBy = null): void
    {
        DB::transaction(function () use ($decidedBy) {
            $this->update(['status' => self::ACTIVE, 'decided_at' => now(), 'decided_by' => $decidedBy]);
            Invoice::issueForPromotion($this);
        }, 3);
    }

    /**
     * Puts first the listings promoted for the day, as long as they are still free then, and marks
     * them with `promoted_day`. Call before the other orderings. Counties, when given, keep the boost
     * to listings that work there.
     *
     * @param  array<int, int>  $countyIds
     */
    public static function boost(Builder $query, string $day, array $countyIds = []): Builder
    {
        $promoted = Listing::query()
            ->select('listings.id')
            ->whereIn('listings.id', self::query()->select('listing_id')->where('status', self::ACTIVE)->whereDate('date', $day))
            ->whereDoesntHave('availabilityBlocks', fn (Builder $blocks) => $blocks->whereDate('date', $day))
            ->servingCounties($countyIds);

        $case = "case when listings.id in ({$promoted->toSql()}) then 1 else 0 end";

        if ($query->getQuery()->columns === null) {
            $query->select('listings.*');
        }

        return $query
            ->selectRaw("{$case} as promoted_day", $promoted->getBindings())
            ->orderByRaw("{$case} desc", $promoted->getBindings());
    }

    public function scopeWithStats(Builder $query): void
    {
        $query->withSum('views', 'impressions')->withCount([
            'views',
            'views as contacts_count' => fn (Builder $views) => $views->whereNotNull('contacted_at'),
        ]);
    }

    /** Shape used by the provider and administration screens. */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'listing_id' => $this->listing_id,
            'listing_title' => $this->listing?->title,
            'date' => $this->date->toDateString(),
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
        ];
    }

    /** Needs the sums from `withStats()`. */
    public function stats(): array
    {
        return [
            'impressions' => (int) $this->views_sum_impressions,
            'people' => (int) $this->views_count,
            'contacts' => (int) $this->contacts_count,
        ];
    }
}
