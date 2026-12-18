<?php

namespace App\Models;

use App\Notifications\InvitationOrderDecided;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/** A client's purchase of one design for one event, paid by bank transfer. */
class InvitationOrder extends Model
{
    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const REJECTED = 'rejected';

    public const CANCELED = 'canceled';

    protected $fillable = ['client_event_id', 'user_id', 'invitation_design_id', 'amount', 'currency', 'status', 'note', 'decided_at', 'decided_by'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'decided_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::created(function (self $order) {
            $order->forceFill(['reference' => 'INV-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->saveQuietly();
        });
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::PENDING);
    }

    /** Marks the order paid: activates the design and issues the invoice. False when already decided. */
    public function confirm(?User $by = null): bool
    {
        $confirmed = DB::transaction(function () use ($by) {
            $order = self::lockForUpdate()->find($this->id);

            if ($order?->status !== self::PENDING || ! $order->event) {
                return false;
            }

            $order->update(['status' => self::CONFIRMED, 'decided_at' => now(), 'decided_by' => $by?->id]);
            $order->event->update(['invitation_design_id' => $order->invitation_design_id]);
            Invoice::issueForInvitation($order);

            return true;
        });

        if ($confirmed) {
            $this->refresh()->user->notify(new InvitationOrderDecided($this));
        }

        return $confirmed;
    }

    public function reject(User $by, ?string $note): bool
    {
        $rejected = self::whereKey($this->id)->pending()
            ->update(['status' => self::REJECTED, 'note' => $note, 'decided_at' => now(), 'decided_by' => $by->id]) === 1;

        if ($rejected) {
            $this->refresh()->user->notify(new InvitationOrderDecided($this));
        }

        return $rejected;
    }

    public function summary(): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'note' => $this->note,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'design' => $this->design->name,
            'requested_at' => $this->created_at?->format('d.m.Y H:i'),
        ];
    }

    public function design(): BelongsTo
    {
        return $this->belongsTo(InvitationDesign::class, 'invitation_design_id');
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
