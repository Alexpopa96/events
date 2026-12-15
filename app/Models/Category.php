<?php

namespace App\Models;

use App\Notifications\CategoryApproved;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Category extends Model
{
    public const APPROVED = 'approved';

    public const PENDING = 'pending';

    public const REJECTED = 'rejected';

    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'icon',
        'description',
        'position',
        'is_active',
        'approval_status',
        'proposed_by_provider_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeSelectableBy(Builder $query, ProviderProfile $profile, ?int $currentId = null): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('is_active', true)
            ->orWhere(fn (Builder $query) => $query
                ->where('approval_status', self::PENDING)
                ->where('proposed_by_provider_id', $profile->id))
            ->when($currentId, fn (Builder $query) => $query->orWhere('id', $currentId)));
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class, 'proposed_by_provider_id');
    }

    /** Makes a proposed category public and tells whoever is waiting for it. */
    public function approve(array $attributes = []): void
    {
        $this->update([...$attributes, 'approval_status' => self::APPROVED, 'is_active' => true]);

        $this->interestedUsers()->each->notify(new CategoryApproved($this));
    }

    /** Whoever proposed the category, plus the providers who put a listing in it. */
    public function interestedUsers(): Collection
    {
        return ProviderProfile::whereKey($this->proposed_by_provider_id)
            ->orWhereHas('listings', fn (Builder $query) => $query->where('category_id', $this->id))
            ->with('user')
            ->get()
            ->map->user
            ->filter();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function quoteRequests(): HasMany
    {
        return $this->hasMany(QuoteRequest::class);
    }
}
