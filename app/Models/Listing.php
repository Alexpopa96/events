<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Listing extends Model
{
    protected $fillable = [
        'provider_profile_id',
        'category_id',
        'title',
        'slug',
        'description',
        'price_type',
        'price_from',
        'price_to',
        'benefits',
        'event_types',
        'currency',
        'deposit_type',
        'deposit_value',
        'county_id',
        'locality_id',
        'serves_nationwide',
        'shows_availability',
        'availability_note',
        'status',
        'rejection_reason',
        'is_featured',
        'views_count',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'price_from' => 'decimal:2',
            'price_to' => 'decimal:2',
            'deposit_value' => 'float',
            'benefits' => 'array',
            'event_types' => 'array',
            'is_featured' => 'boolean',
            'serves_nationwide' => 'boolean',
            'shows_availability' => 'boolean',
            'hidden_by_plan' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Anything that changes which listings are published can change which ones the plan covers.
        static::saved(function (Listing $listing) {
            if ($listing->wasRecentlyCreated || $listing->wasChanged(['status', 'published_at'])) {
                $listing->providerProfile?->syncPlanVisibility();
            }
        });

        static::deleted(fn (Listing $listing) => $listing->providerProfile?->syncPlanVisibility());
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Event types proposed by providers that this listing carries and nobody has reviewed yet. */
    public function pendingEventTypes(): Collection
    {
        return EventType::where('approval_status', EventType::PENDING)
            ->whereIn('value', $this->event_types ?? [])
            ->get();
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }

    /** The counties served besides the home one (`county_id`), which is not repeated here. */
    public function servedCounties(): BelongsToMany
    {
        return $this->belongsToMany(County::class, 'listing_county');
    }

    /** Each listing (service) keeps its own calendar. */
    public function availabilityBlocks(): HasMany
    {
        return $this->hasMany(AvailabilityBlock::class);
    }

    public function discounts(): BelongsToMany
    {
        return $this->belongsToMany(ListingDiscount::class, 'listing_discount_listing');
    }

    /** The label for a card: the biggest running percentage first. Eager load `discounts` with `running()`. */
    public function discountLabel(): ?string
    {
        return $this->discounts->sortByDesc('percent')->first()?->label();
    }

    public function media(): HasMany
    {
        return $this->hasMany(ListingMedia::class)->orderBy('position');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('status', 'approved');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ListingEvent::class);
    }

    /**
     * What visitors may see: approved listings of providers that are currently active.
     */
    public function scopePubliclyVisible(Builder $query): void
    {
        $query->where('listings.status', 'published')
            ->where('listings.hidden_by_plan', false)
            ->whereHas('providerProfile', fn (Builder $provider) => $provider->where('status', 'active'));
    }

    /**
     * Listings that work in any of the given counties: based there, listing it as an extra county,
     * or serving the whole country. No counties means no restriction.
     *
     * @param  array<int, int>  $countyIds
     */
    public function scopeServingCounties(Builder $query, array $countyIds): void
    {
        if ($countyIds === []) {
            return;
        }

        $query->where(fn (Builder $serving) => $serving
            ->whereIn('listings.county_id', $countyIds)
            ->orWhere('listings.serves_nationwide', true)
            ->orWhereIn('listings.id', DB::table('listing_county')->whereIn('county_id', $countyIds)->select('listing_id')));
    }

    /**
     * Listings with a real presence in the counties: based there or listing them by choice, but
     * not those that only serve the whole country. This is what makes a county page worth indexing.
     *
     * @param  array<int, int>  $countyIds
     */
    public function scopeAnchoredIn(Builder $query, array $countyIds): void
    {
        $query->where(fn (Builder $anchored) => $anchored
            ->whereIn('listings.county_id', $countyIds)
            ->orWhereIn('listings.id', DB::table('listing_county')->whereIn('county_id', $countyIds)->select('listing_id')));
    }

    /** Needs `servedCounties` loaded when listings are handled in bulk. */
    public function isAnchoredIn(County $county): bool
    {
        return $this->county_id === $county->id || $this->servedCounties->contains('id', $county->id);
    }

    /**
     * Local first: listings based in one of the counties, then those that travel there, then the
     * ones serving the whole country. Meant to lead a "recommended" order, not to override a sort
     * the visitor chose.
     *
     * @param  array<int, int>  $countyIds
     */
    public function scopeOrderByCountyProximity(Builder $query, array $countyIds): void
    {
        if ($countyIds === []) {
            return;
        }

        $marks = implode(',', array_fill(0, count($countyIds), '?'));

        $query->orderByRaw(
            "case when listings.county_id in ({$marks}) then 0 when listings.serves_nationwide = 1 then 2 else 1 end",
            array_values($countyIds)
        );
    }

    public function scopeOrderByPlanPriority(Builder $query): void
    {
        SubscriptionPlan::orderByPriority($query, 'listings.provider_profile_id');
    }

    public function isPubliclyVisible(): bool
    {
        return $this->status === 'published' && ! $this->hidden_by_plan && $this->providerProfile->status === 'active';
    }

    public function averageRating(): float
    {
        return round((float) $this->approvedReviews()->avg('rating'), 1);
    }

    /**
     * Only clients who actually talked to the provider about this listing (the provider
     * replied in the thread) may review it, and the provider never reviews themselves.
     */
    public function canBeReviewedBy(User $user): bool
    {
        $providerUserId = $this->providerProfile->user_id;

        if ($providerUserId === $user->id) {
            return false;
        }

        return $this->conversations()
            ->where('client_id', $user->id)
            ->whereHas('messages', fn ($messages) => $messages->where('sender_id', $providerUserId))
            ->exists();
    }
}
