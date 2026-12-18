<?php

namespace App\Console\Commands;

use App\Models\DatePromotion;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Notifications\FreeDayReminder;
use App\Support\PromotionSettings;
use Carbon\CarbonInterface;
use Illuminate\Console\Command;

/**
 * Tells providers about a Saturday still free on one of their listings, while there is time to sell
 * it. At most one message per provider every two weeks, and none to those who turned it off.
 */
class RemindFreeDays extends Command
{
    protected $signature = 'promotions:remind-free-days';

    protected $description = 'Remind providers of free Saturdays they can promote';

    /** Days from today: late enough to still be booked, close enough to be urgent. */
    private const FROM = 14;

    private const TO = 56;

    public function handle(): int
    {
        $maxSlots = PromotionSettings::all()['max_slots'];
        $sent = 0;

        ProviderProfile::query()
            ->where('status', 'active')
            ->where('promotion_reminders', true)
            // A day short of two weeks, so a weekly run doesn't slip to every third one.
            ->where(fn ($query) => $query->whereNull('promotion_reminded_at')->orWhere('promotion_reminded_at', '<=', now()->subDays(13)))
            ->with('user')
            ->lazyById()
            ->each(function (ProviderProfile $profile) use ($maxSlots, &$sent) {
                if (! $profile->user || ! ($found = $this->freeSaturday($profile, $maxSlots))) {
                    return;
                }

                [$listing, $day] = $found;

                $profile->user->notify(new FreeDayReminder($listing, $day->toDateString()));
                $profile->forceFill(['promotion_reminded_at' => now()])->saveQuietly();
                $sent++;
            });

        $this->info("Sent {$sent} free day reminder(s).");

        return self::SUCCESS;
    }

    /**
     * The soonest Saturday that can still be promoted, on any of the provider's published listings.
     *
     * @return array{Listing, CarbonInterface}|null
     */
    private function freeSaturday(ProviderProfile $profile, int $maxSlots): ?array
    {
        $listings = $profile->listings()->publiclyVisible()->orderBy('listings.id')->get();
        $day = today()->addDays(self::FROM);
        $day = $day->isSaturday() ? $day : $day->next(CarbonInterface::SATURDAY);

        for (; $day->lte(today()->addDays(self::TO)); $day = $day->addWeek()) {
            foreach ($listings as $listing) {
                $date = $day->toDateString();

                if ($listing->availabilityBlocks()->whereDate('date', $date)->doesntExist()
                    && DatePromotion::holdingSlot()->whereDate('date', $date)->where('listing_id', $listing->id)->doesntExist()
                    && DatePromotion::slotsTaken($listing, $date) < $maxSlots) {
                    return [$listing, $day];
                }
            }
        }

        return null;
    }
}
