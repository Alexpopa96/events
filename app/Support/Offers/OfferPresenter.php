<?php

namespace App\Support\Offers;

use App\Models\Offer;

/** An offer as its provider sees it, price history included. */
class OfferPresenter
{
    public static function forProvider(?Offer $offer): ?array
    {
        if (! $offer) {
            return null;
        }

        return [
            'id' => $offer->id,
            'status' => $offer->effectiveStatus(),
            'price' => $offer->price,
            'includes' => $offer->includes ?? [],
            'message' => $offer->message,
            'listing_id' => $offer->listing_id,
            'valid_until' => $offer->valid_until->toDateString(),
            'editable' => $offer->isEditable(),
            'items' => $offer->items ?? [],
            'deposit_type' => $offer->deposit_type,
            'deposit_value' => $offer->deposit_value,
            'event_date' => $offer->event_date?->toDateString(),
            'guest_count' => $offer->guest_count,
            'location' => $offer->location,
            'version' => $offer->revisions->last()?->version ?? 0,
            'revisions' => $offer->revisions->map(fn ($revision) => [
                'version' => $revision->version,
                'price' => $revision->price,
                'sent_at' => $revision->created_at->format('d.m.Y H:i'),
                'valid_until' => $revision->valid_until->format('d.m.Y'),
            ])->values(),
        ];
    }
}
