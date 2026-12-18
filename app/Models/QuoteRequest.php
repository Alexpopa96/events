<?php

namespace App\Models;

use App\Support\Planning\PlanningEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuoteRequest extends Model
{
    protected $fillable = [
        'provider_profile_id',
        'listing_id',
        'category_id',
        'title',
        'user_id',
        'group_token',
        'name',
        'email',
        'phone',
        'contact_method',
        'platform_only',
        'event_date',
        'event_type',
        'county_id',
        'locality_id',
        'city',
        'county',
        'guest_count',
        'budget_range',
        'preferences',
        'message',
        'notes',
        'status',
        'rejection_reason',
        'approved_at',
        'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'preferences' => 'array',
            'platform_only' => 'boolean',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Offers, bookings and budget follow the event that was selected when the request was sent.
        static::creating(function (self $request) {
            if (! $request->client_event_id && $request->user_id && $user = User::find($request->user_id)) {
                $request->client_event_id = PlanningEvent::for($user)?->id;
            }
        });
    }

    /**
     * Open requests a provider may see: those sent to them, plus the public ones
     * in categories where they have a published listing that serves the request's county.
     * A public request without a county is for everyone in its category.
     */
    public function scopeVisibleTo(Builder $query, ProviderProfile $profile): void
    {
        $listings = fn () => Listing::query()->where('listings.provider_profile_id', $profile->id)->publiclyVisible();

        $servesTheCounty = $listings()
            ->whereColumn('listings.category_id', 'quote_requests.category_id')
            ->where(fn (Builder $listing) => $listing
                ->whereColumn('listings.county_id', 'quote_requests.county_id')
                ->orWhere('listings.serves_nationwide', true)
                ->orWhereExists(fn ($extra) => $extra->selectRaw('1')
                    ->from('listing_county')
                    ->whereColumn('listing_county.listing_id', 'listings.id')
                    ->whereColumn('listing_county.county_id', 'quote_requests.county_id')));

        $query->where('status', 'open')->where(fn (Builder $query) => $query
            ->where('provider_profile_id', $profile->id)
            ->orWhere(fn (Builder $query) => $query
                ->whereNull('provider_profile_id')
                ->where(fn (Builder $public) => $public
                    ->where(fn (Builder $anywhere) => $anywhere
                        ->whereNull('county_id')
                        ->whereIn('category_id', $listings()->select('listings.category_id')))
                    ->orWhereExists($servesTheCounty->select('listings.id')))));
    }

    /**
     * Requests anyone may see; the ones sent to a single provider stay private.
     */
    public function scopePubliclyListed(Builder $query): void
    {
        $query->whereNull('provider_profile_id');
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class);
    }

    public function locality(): BelongsTo
    {
        return $this->belongsTo(Locality::class);
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /**
     * The other requests submitted alongside this one as a package (same event,
     * several service categories at once). Empty when this request stands alone.
     */
    public function siblings(): HasMany
    {
        return $this->hasMany(self::class, 'group_token', 'group_token')
            ->where('id', '!=', $this->id);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ListingEvent::class);
    }

    public function isPendingReview(): bool
    {
        return $this->status === 'pending_review';
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Store phone numbers in E.164 whenever they are valid Romanian numbers.
     */
    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $value) => filled($value) ? (User::normalizePhone($value) ?? $value) : null);
    }
}
