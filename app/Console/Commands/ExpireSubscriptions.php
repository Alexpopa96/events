<?php

namespace App\Console\Commands;

use App\Models\ProviderProfile;
use App\Models\ProviderSubscription;
use App\Notifications\SubscriptionExpired;
use Illuminate\Console\Command;

/**
 * Closes subscriptions whose period is over and tells the provider. Plan limits don't
 * wait for this: ProviderProfile::currentSubscription() already ignores ended periods.
 */
class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'Mark ended subscriptions as expired and notify the providers who lost a paid plan';

    public function handle(): int
    {
        $subscriptions = ProviderSubscription::query()
            ->whereIn('status', ['active', 'past_due'])
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->with(['plan', 'providerProfile.user'])
            ->get();

        foreach ($subscriptions as $subscription) {
            $subscription->update(['status' => 'expired']);

            $profile = $subscription->providerProfile;

            // Nothing was lost on the free plan, or when a newer subscription already took over.
            if ($subscription->plan->isFree() || $profile?->currentSubscription) {
                continue;
            }

            $profile?->user?->notify(new SubscriptionExpired($subscription));
        }

        // Also catches changes no model event sees, such as an edited plan limit.
        ProviderProfile::whereHas('listings', fn ($listings) => $listings->where('status', 'published'))
            ->lazyById()
            ->each(fn (ProviderProfile $profile) => $profile->syncPlanVisibility());

        $this->info("Expired {$subscriptions->count()} subscription(s).");

        return self::SUCCESS;
    }
}
