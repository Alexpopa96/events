<?php

namespace App\Support;

use App\Models\DatePromotion;
use App\Models\DatePromotionView;
use App\Models\Listing;
use Illuminate\Http\Request;

/**
 * What a promoted day brought: how often the listing was shown at the top, to how many people, and
 * how many of those then got in touch. Visitors are clients and guests; staff, providers and
 * crawlers are not counted.
 */
class PromotionStats
{
    /** @param  iterable<int, int>  $listingIds  The listings just shown as promoted for `$day`. */
    public static function shown(Request $request, iterable $listingIds, ?string $day): void
    {
        $listingIds = collect($listingIds);

        if (! $day || $listingIds->isEmpty() || ! self::counts($request)) {
            return;
        }

        $visitor = self::visitors($request)[0];

        DatePromotion::where('status', DatePromotion::ACTIVE)
            ->whereDate('date', $day)
            ->whereIn('listing_id', $listingIds)
            ->pluck('id')
            ->each(function (int $id) use ($visitor) {
                DatePromotionView::firstOrCreate(['date_promotion_id' => $id, 'visitor' => $visitor])->increment('impressions');
            });
    }

    /** A contact counts only for someone who had been shown the promotion, and once per person. */
    public static function contacted(Request $request, Listing $listing): void
    {
        if (! self::counts($request)) {
            return;
        }

        DatePromotionView::whereIn('date_promotion_id', DatePromotion::query()
            ->select('id')
            ->where('listing_id', $listing->id)
            ->where('status', DatePromotion::ACTIVE)
            ->upcoming())
            // Both, so someone who browsed as a guest and signed in to write is recognised.
            ->whereIn('visitor', self::visitors($request))
            ->get()
            ->groupBy('date_promotion_id')
            ->each(function ($views) {
                if ($views->whereNotNull('contacted_at')->isEmpty()) {
                    $views->first()->update(['contacted_at' => now()]);
                }
            });
    }

    private static function counts(Request $request): bool
    {
        $user = $request->user();

        return (! $user || $user->hasRole('client'))
            && ! preg_match('/bot|crawl|spider|slurp|preview/i', (string) $request->userAgent());
    }

    /** @return list<string> The account first when signed in, then the address. */
    private static function visitors(Request $request): array
    {
        $identities = array_filter([
            $request->user() ? "user:{$request->user()->id}" : null,
            "ip:{$request->ip()}",
        ]);

        return array_values(array_map(fn (string $identity) => hash_hmac('sha256', $identity, (string) config('app.key')), $identities));
    }
}
