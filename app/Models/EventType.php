<?php

namespace App\Models;

use App\Notifications\EventTypeApproved;
use App\Support\EventTypes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** An entry of the event types nomenclature: built-in, added by an admin or proposed by a provider. */
class EventType extends Model
{
    public const APPROVED = 'approved';

    public const PENDING = 'pending';

    public const REJECTED = 'rejected';

    protected $fillable = ['value', 'label', 'position', 'is_active', 'approval_status', 'proposed_by_provider_id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopePublic(Builder $query): void
    {
        $query->where('approval_status', self::APPROVED)->where('is_active', true);
    }

    /** Makes a proposed type public and tells whoever is waiting for it. */
    public function approve(array $attributes = []): void
    {
        $this->update([...$attributes, 'approval_status' => self::APPROVED]);

        $this->interestedUsers()->each->notify(new EventTypeApproved($this));
    }

    /** The type a typed-in name refers to, whether it matches the stored value or the current label. */
    public static function findByName(string $name, ?int $exceptId = null): ?self
    {
        $slug = Str::slug($name);

        return self::when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->get()
            ->first(fn (self $type) => Str::slug($type->label) === $slug)
            ?? self::when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
                ->where('value', $slug)
                ->first();
    }

    /** Where a new type goes: after the others, but before "Altele". */
    public static function nextPosition(): int
    {
        return (int) self::where('value', '!=', EventTypes::OTHER)->max('position') + 1;
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class, 'proposed_by_provider_id');
    }

    /** Whoever proposed the type, plus the providers who put it on a listing. */
    public function interestedUsers(): Collection
    {
        return ProviderProfile::whereKey($this->proposed_by_provider_id)
            ->orWhereHas('listings', fn ($query) => $query->whereJsonContains('event_types', $this->value))
            ->with('user')
            ->get()
            ->map->user
            ->filter();
    }
}
