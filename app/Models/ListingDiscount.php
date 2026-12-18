<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A provider's own discount on their services, for events on certain weekdays or in a certain period.
 * Shown to clients as "Promoții"; not to be confused with DatePromotion, a paid position in the lists.
 */
class ListingDiscount extends Model
{
    public const PERCENT = 'percent';

    public const PRICE = 'price';

    public const BONUS = 'bonus';

    private const WEEKDAYS = [1 => 'luni', 'marți', 'miercuri', 'joi', 'vineri', 'sâmbătă', 'duminică'];

    private const MONTHS = [1 => 'ian', 'feb', 'mar', 'apr', 'mai', 'iun', 'iul', 'aug', 'sep', 'oct', 'nov', 'dec'];

    protected $attributes = ['is_active' => true, 'repeats_yearly' => false];

    protected $fillable = [
        'provider_profile_id',
        'type',
        'percent',
        'price',
        'bonus',
        'weekdays',
        'starts_on',
        'ends_on',
        'repeats_yearly',
        'book_until',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'percent' => 'integer',
            'price' => 'decimal:2',
            'weekdays' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'repeats_yearly' => 'boolean',
            'book_until' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function providerProfile(): BelongsTo
    {
        return $this->belongsTo(ProviderProfile::class);
    }

    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class, 'listing_discount_listing');
    }

    /** What clients may see: switched on and not over yet. */
    public function scopeRunning(Builder $query): void
    {
        $today = today()->toDateString();

        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('book_until')->orWhereDate('book_until', '>=', $today))
            ->where(fn (Builder $q) => $q->where('repeats_yearly', true)->orWhereNull('ends_on')->orWhereDate('ends_on', '>=', $today));
    }

    /** 'paused', 'expired', 'scheduled' (its period has not started) or 'active'. */
    public function status(): string
    {
        return match (true) {
            ! $this->is_active => 'paused',
            $this->book_until?->lt(today()) || (! $this->repeats_yearly && $this->ends_on?->lt(today())) => 'expired',
            ! $this->repeats_yearly && (bool) $this->starts_on?->gt(today()) => 'scheduled',
            default => 'active',
        };
    }

    public function benefitLabel(): string
    {
        return match ($this->type) {
            self::PERCENT => "-{$this->percent}%",
            self::PRICE => number_format((float) $this->price, 0, ',', '.').' lei',
            default => (string) $this->bonus,
        };
    }

    /** "luni–joi", "weekend", "10 ian – 31 mar"; empty when it always applies. */
    public function whenLabel(): string
    {
        $parts = [];
        $days = collect($this->weekdays ?? [])->sort()->values();

        if ($days->isNotEmpty() && $days->count() < 7) {
            $parts[] = match (true) {
                $days->all() === [6, 7] => 'în weekend',
                $days->count() > 2 && $days->last() - $days->first() === $days->count() - 1 => self::WEEKDAYS[$days->first()].'–'.self::WEEKDAYS[$days->last()],
                default => $days->map(fn (int $day) => self::WEEKDAYS[$day])->join(', ', ' și '),
            };
        }

        if ($this->starts_on && $this->ends_on) {
            $day = fn ($date) => $date->day.' '.self::MONTHS[$date->month].($this->repeats_yearly ? '' : ' '.$date->year);
            $parts[] = $day($this->starts_on).' – '.$day($this->ends_on);
        }

        return implode(', ', $parts);
    }

    public function label(): string
    {
        return trim($this->benefitLabel().' '.$this->whenLabel());
    }

    /** What the pages need to show a discount and to tell whether it covers a chosen date. */
    public function summary(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'percent' => $this->percent,
            'price' => $this->price === null ? null : (float) $this->price,
            'bonus' => $this->bonus,
            'weekdays' => $this->weekdays,
            'starts_on' => $this->starts_on?->toDateString(),
            'ends_on' => $this->ends_on?->toDateString(),
            'repeats_yearly' => $this->repeats_yearly,
            'book_until' => $this->book_until?->toDateString(),
            'benefit' => $this->benefitLabel(),
            'when' => $this->whenLabel(),
            'label' => $this->label(),
        ];
    }
}
