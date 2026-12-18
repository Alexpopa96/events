<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The offer exactly as it was sent one time. Written once, never edited. */
class OfferRevision extends Model
{
    protected $fillable = [
        'offer_id', 'version', 'price', 'items', 'includes', 'message',
        'valid_until', 'event_date', 'guest_count', 'location',
        'deposit_type', 'deposit_value',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'items' => 'array',
            'deposit_value' => 'float',
            'includes' => 'array',
            'valid_until' => 'date',
            'event_date' => 'date',
        ];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
