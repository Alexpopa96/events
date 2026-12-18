<?php

namespace App\Support\Planning;

use App\Models\ClientEvent;
use App\Models\Offer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The offers accepted by anyone organising the event. */
class Bookings
{
    public static function for(ClientEvent $event): Collection
    {
        return Offer::where('status', Offer::ACCEPTED)
            ->whereHas('quoteRequest', fn (Builder $request) => $request
                ->where('client_event_id', $event->id)
                ->whereIn('user_id', $event->participantIds()))
            ->with(['providerProfile:id,company_name,slug', 'quoteRequest.category.parent'])
            ->latest('responded_at')
            ->get();
    }

    /** Slugs of the categories already booked, parents included. */
    public static function categorySlugs(ClientEvent $event): array
    {
        return self::for($event)
            ->flatMap(fn (Offer $offer) => [$offer->quoteRequest->category?->slug, $offer->quoteRequest->category?->parent?->slug])
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
