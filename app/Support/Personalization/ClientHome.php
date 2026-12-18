<?php

namespace App\Support\Personalization;

use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\Conversation;
use App\Models\DatePromotion;
use App\Models\EventType;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\User;
use App\Support\Listings\ListingCardData;
use App\Support\Planning\PlanningEvent;
use App\Support\PromotionStats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The personalised part of a client's home screen. */
class ClientHome
{
    public static function for(User $user): array
    {
        $event = PlanningEvent::for($user);

        if (! $event) {
            return ['completed' => false, 'event' => null, 'plan' => [], 'sections' => []];
        }

        $plan = self::plan($user, $event);

        return [
            'completed' => $event->completed_at !== null,
            'event' => [
                'type' => $event->event_type,
                'type_label' => $event->event_type ? EventType::where('value', $event->event_type)->value('label') : null,
                'date_label' => self::dateLabel($event),
                'days_left' => $event->date_precision === 'day' ? $event->daysLeft() : null,
                'is_past' => $event->isPast(),
                'county' => $event->county?->name,
            ],
            'plan' => $plan->values(),
            'sections' => self::sections($event, $plan),
        ];
    }

    private static function dateLabel(ClientEvent $event): ?string
    {
        return $event->event_date?->locale('ro')
            ->translatedFormat($event->date_precision === 'month' ? 'F Y' : 'j F Y');
    }

    /** Each wanted service and how far the client has got with it, read from what they already did. */
    public static function plan(User $user, ClientEvent $event): Collection
    {
        if (! $event->category_ids) {
            return collect();
        }

        return Category::with('children:id,parent_id')
            ->whereIn('id', $event->category_ids)
            ->where('is_active', true)
            ->orderBy('position')
            ->get()
            ->map(function (Category $category) use ($user, $event) {
                $ids = [$category->id, ...$category->children->pluck('id')];
                $inCategory = fn (Builder $listing) => $listing->whereIn('category_id', $ids);
                $requests = $user->quoteRequests()->where('client_event_id', $event->id)->whereIn('category_id', $ids)->where('status', '!=', 'rejected');

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                    'status' => match (true) {
                        (clone $requests)->whereHas('offers', fn (Builder $offer) => $offer->where('status', Offer::ACCEPTED))->exists() => 'booked',
                        Conversation::where('client_id', $user->id)->whereHas('listing', $inCategory)->exists() => 'talking',
                        $requests->exists() => 'requested',
                        $user->favorites()->whereHas('listing', $inCategory)->exists() => 'favorite',
                        default => 'todo',
                    },
                ];
            });
    }

    /** Recommendations for the services still open, a few categories at a time. */
    private static function sections(ClientEvent $event, Collection $plan): array
    {
        return $plan->whereIn('status', ['todo', 'favorite'])
            ->map(function (array $item) use ($event) {
                $ids = [$item['id'], ...Category::where('parent_id', $item['id'])->pluck('id')];

                $query = ListingCardData::withRelations(Listing::query()->publiclyVisible())
                    ->whereIn('category_id', $ids);

                $day = $event->upcomingDay();

                if ($day) {
                    DatePromotion::boost($query, $day, array_filter([$event->county_id]));
                }

                $listings = Recommendations::order(Recommendations::nearby($query, $event), $event)->take(6)->get()
                    ->map(fn (Listing $listing) => ListingCardData::from($listing, $day));

                return [
                    'name' => $item['name'],
                    'slug' => $item['slug'],
                    'listings' => $listings,
                ];
            })
            ->filter(fn (array $section) => $section['listings']->isNotEmpty())
            ->take(3)
            ->values()
            ->each(fn (array $section) => PromotionStats::shown(
                request(), $section['listings']->whereNotNull('promoted_date')->pluck('id'), $event->upcomingDay()
            ))
            ->all();
    }
}
