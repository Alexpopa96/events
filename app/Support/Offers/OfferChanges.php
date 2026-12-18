<?php

namespace App\Support\Offers;

use App\Models\Offer;
use App\Models\OfferRevision;
use App\Models\QuoteRequest;

/** What a proposal changes compared with what the client asked for. */
class OfferChanges
{
    /**
     * @return array<int, array{label: string, from: ?string, to: string}>
     */
    public static function between(QuoteRequest $request, Offer|OfferRevision $offer): array
    {
        $pairs = [
            ['Data evenimentului', $request->event_date?->format('d.m.Y'), $offer->event_date?->format('d.m.Y')],
            ['Invitați', $request->guest_count, $offer->guest_count],
            ['Locație', $request->city, $offer->location],
        ];

        return collect($pairs)
            ->filter(fn (array $pair) => filled($pair[2]) && $pair[2] !== $pair[1])
            ->map(fn (array $pair) => ['label' => $pair[0], 'from' => $pair[1], 'to' => $pair[2]])
            ->values()
            ->all();
    }
}
