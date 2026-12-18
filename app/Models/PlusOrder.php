<?php

namespace App\Models;

use App\Notifications\PlusOrderDecided;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** A client's purchase of the "Eveniment Plus" package for one event. */
class PlusOrder extends Model
{
    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const REJECTED = 'rejected';

    public const CANCELED = 'canceled';

    protected $fillable = ['client_event_id', 'user_id', 'amount', 'currency', 'status', 'note', 'decided_at', 'decided_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'decided_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::created(function (self $order) {
            $order->forceFill(['reference' => 'PLUS-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
        });
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::PENDING);
    }

    /** Marks the order paid: unlocks the event and issues the invoice. False when it was already decided. */
    public function confirm(?User $by = null): bool
    {
        $confirmed = DB::transaction(function () use ($by) {
            $order = self::lockForUpdate()->find($this->id);

            if ($order?->status !== self::PENDING || ! $order->event) {
                return false;
            }

            $order->update(['status' => self::CONFIRMED, 'decided_at' => now(), 'decided_by' => $by?->id]);
            $order->event->update(['plus_at' => $order->event->plus_at ?? now()]);
            Invoice::issueForPlus($order);

            return true;
        });

        if ($confirmed) {
            $this->refresh()->user->notify(new PlusOrderDecided($this));
        }

        return $confirmed;
    }

    public function reject(User $by, ?string $note): bool
    {
        $rejected = self::whereKey($this->id)->pending()
            ->update(['status' => self::REJECTED, 'note' => $note, 'decided_at' => now(), 'decided_by' => $by->id]) === 1;

        if ($rejected) {
            $this->refresh()->user->notify(new PlusOrderDecided($this));
        }

        return $rejected;
    }

    public function summary(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'requested_at' => $this->created_at?->format('d.m.Y H:i'),
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(ClientEvent::class, 'client_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
