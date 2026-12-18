<?php

namespace App\Support\Personalization;

use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\County;
use App\Models\Listing;
use App\Support\Listings\ListingQueryScope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ranks listings against a client's event. It reorders, and `nearby()` narrows to one county away;
 * featured and priority-plan listings come first, ranked by the event among themselves.
 */
class Recommendations
{
    /** The chosen categories together with their subcategories. */
    public static function categoryIds(ClientEvent $event): array
    {
        $ids = $event->category_ids ?? [];

        return $ids ? [...$ids, ...Category::whereIn('parent_id', $ids)->pluck('id')->all()] : [];
    }

    /** Keeps the listings based in, or serving, the event's county or one bordering it. */
    public static function nearby(Builder $query, ClientEvent $event): Builder
    {
        return $event->county_id
            ? $query->servingCounties(County::idsWithinOneCounty($event->county_id))
            : $query;
    }

    public static function order(Builder $query, ClientEvent $event): Builder
    {
        $parts = [];
        $bindings = [];

        foreach (self::criteria($event) as [$points, $criterion]) {
            $matching = Listing::query()->select('listings.id');
            $criterion($matching);

            $parts[] = "case when listings.id in ({$matching->toSql()}) then {$points} else 0 end";
            array_push($bindings, ...$matching->getBindings());
        }

        return $query->orderByDesc('listings.is_featured')
            ->orderByPlanPriority()
            ->when($parts, fn (Builder $query) => $query->orderByRaw('('.implode(' + ', $parts).') desc', $bindings))
            ->orderByDesc('listings.published_at');
    }

    /** @return list<array{int, callable(Builder): mixed}> */
    private static function criteria(ClientEvent $event): array
    {
        $criteria = [];

        if ($categories = self::categoryIds($event)) {
            $criteria[] = [40, fn (Builder $q) => $q->whereIn('listings.category_id', $categories)];
        }

        if ($event->county_id) {
            // Serving the county counts; travelling there by choice counts for more than serving the
            // whole country, and being based there for the most.
            $criteria[] = [15, fn (Builder $q) => $q->servingCounties([$event->county_id])];
            $criteria[] = [5, fn (Builder $q) => $q->where('listings.serves_nationwide', false)->servingCounties([$event->county_id])];
            $criteria[] = [10, fn (Builder $q) => $q->where('listings.county_id', $event->county_id)];
        }

        if ($event->event_type) {
            $criteria[] = [25, fn (Builder $q) => ListingQueryScope::servesEventTypes($q, [$event->event_type])];
        }

        if ($day = $event->upcomingDay()) {
            $criteria[] = [$event->priority === 'availability' ? 35 : 15, fn (Builder $q) => $q->whereDoesntHave(
                'availabilityBlocks', fn (Builder $blocks) => $blocks->whereDate('date', $day)
            )];
        }

        $criteria[] = [$event->priority === 'reviews' ? 30 : 10, fn (Builder $q) => ListingQueryScope::ratingAtLeast($q, 4)];

        // Without a stated budget, caring about price still favours the cheaper side.
        $tier = $event->budget_tier ?? ($event->priority === 'price' ? 'economic' : null);

        if ($tier) {
            $criteria[] = [$event->priority === 'price' ? 30 : 15, fn (Builder $q) => self::inPriceTier($q, $tier)];
        }

        return $criteria;
    }

    /** "Cheap" and "premium" are relative to other listings of the same category and kind of price. */
    private static function inPriceTier(Builder $query, string $tier): void
    {
        $average = '(select avg(peers.price_from) from listings as peers
            where peers.category_id = listings.category_id and peers.price_type = listings.price_type and peers.status = ?)';

        $condition = match ($tier) {
            'economic' => "listings.price_from <= {$average}",
            'premium' => "listings.price_from >= {$average}",
            default => "listings.price_from between 0.7 * {$average} and 1.3 * {$average}",
        };

        $query->whereRaw($condition, array_fill(0, $tier === 'echilibrat' ? 2 : 1, 'published'));
    }
}
