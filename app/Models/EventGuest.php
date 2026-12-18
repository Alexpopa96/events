<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EventGuest extends Model
{
    public const PENDING = 'pending';

    public const YES = 'yes';

    public const NO = 'no';

    protected $fillable = ['client_event_id', 'name', 'phone', 'party_size', 'status', 'attending', 'note', 'responded_at', 'event_table_id', 'menu'];

    protected function casts(): array
    {
        return ['party_size' => 'integer', 'attending' => 'integer', 'menu' => 'array', 'responded_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $guest) => $guest->token ??= Str::random(32));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ClientEvent::class, 'client_event_id');
    }

    /** The seats this guest takes at a table. */
    public function seats(): int
    {
        return match ($this->status) {
            self::YES => (int) $this->attending,
            self::NO => 0,
            default => $this->party_size,
        };
    }

    /** Records an answer; only someone who comes takes places. */
    public function answer(string $status, ?int $attending = null): void
    {
        $this->fill([
            'status' => $status,
            'attending' => $status === self::YES ? min($attending ?: $this->party_size, $this->party_size) : null,
            'responded_at' => $status === self::PENDING ? null : now(),
            // Whoever does not come takes no seat and no portion.
            ...($status === self::NO ? ['event_table_id' => null, 'menu' => null] : []),
        ])->save();
    }
}
