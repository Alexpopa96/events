<?php

namespace App\Http\Controllers\Provider\Availability;

use App\Http\Controllers\Controller;
use App\Models\AvailabilityBlock;
use App\Models\DatePromotion;
use App\Models\Listing;
use App\Http\Controllers\Provider\Subscription\Index as SubscriptionIndex;
use App\Support\Billing;
use App\Support\PromotionSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every listing (service) has its own calendar; `?listing=` picks the one shown.
 */
class Index extends Controller
{
    public function __invoke(Request $request): Response
    {
        $listings = $request->user()->providerProfile->listings()
            ->where('status', 'published')
            ->where('hidden_by_plan', false)
            ->with(['category:id,name', 'media' => fn ($query) => $query->where('type', '!=', 'video')->reorder()->orderByDesc('is_cover')->orderBy('position')])
            ->withCount(['availabilityBlocks as busy_days_count' => fn ($query) => $query->whereDate('date', '>=', now()->toDateString())])
            ->orderBy('title')
            ->get();

        $selected = $listings->firstWhere('id', $request->integer('listing')) ?? $listings->first();

        $blocks = $selected
            ? $selected->availabilityBlocks()
                ->where('date', '>=', now()->subDays(7)->toDateString())
                ->with('offer.quoteRequest:id,title')
                ->orderBy('date')
                ->get()
                ->map(fn (AvailabilityBlock $block) => [
                    'id' => $block->id,
                    'date' => $block->date->toDateString(),
                    'source' => $block->source,
                    'note' => $block->note,
                    'lead_title' => $block->offer?->quoteRequest?->title,
                ])
            : [];

        return Inertia::render('Provider/Availability/Index', [
            'listings' => $listings->map(fn (Listing $listing) => [
                'id' => $listing->id,
                'title' => $listing->title,
                'category' => $listing->category?->name,
                'cover_url' => $listing->media->first() ? "/storage/{$listing->media->first()->path}" : null,
                'busy_days' => $listing->busy_days_count,
            ]),
            'selectedListingId' => $selected?->id,
            'blocks' => $blocks,
            'promotion' => [
                'price' => PromotionSettings::all()['price'],
                'simulated' => Billing::isSimulated(),
                // The day a reminder linked to, to open the picker on it.
                'open_day' => $request->date('promoveaza', 'Y-m-d')?->toDateString(),
                'reminders' => (bool) ($request->user()->providerProfile->fresh()->promotion_reminders),
                'bank' => SubscriptionIndex::bankDetails(),
                'available' => (bool) $selected && $request->user()->providerProfile->listings()->publiclyVisible()->whereKey($selected->id)->exists(),
                // Unpaid requests still ahead, plus every promotion that ran, with what it brought.
                'items' => DatePromotion::where('provider_profile_id', $request->user()->providerProfile->id)
                    ->where(fn ($query) => $query
                        ->where('status', DatePromotion::ACTIVE)
                        ->orWhere(fn ($query) => $query->pending()->upcoming()))
                    ->with('listing:id,title')
                    ->withStats()
                    ->orderByDesc('date')
                    ->limit(30)
                    ->get()
                    ->map(fn (DatePromotion $promotion) => [...$promotion->summary(), 'stats' => $promotion->stats()]),
            ],
        ]);
    }
}
