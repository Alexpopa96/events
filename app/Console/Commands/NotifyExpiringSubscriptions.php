<?php

namespace App\Console\Commands;

use App\Models\ProviderSubscription;
use App\Notifications\SubscriptionExpiringSoon;
use App\Support\Billing;
use Illuminate\Console\Command;

/**
 * Daily heads-up to providers whose paid subscription ends within the next 3 days,
 * sent once per subscription (reminder_sent_at guards against repeats).
 */
class NotifyExpiringSubscriptions extends Command
{
    protected $signature = 'subscriptions:notify-expiring';

    protected $description = 'Email providers whose paid subscription is about to expire and has not been reminded yet';

    public function handle(): int
    {
        $subscriptions = ProviderSubscription::query()
            ->whereIn('status', ['active', 'past_due'])
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [now(), now()->addDays(3)])
            ->whereNull('reminder_sent_at')
            ->when(Billing::isSimulated(), fn ($query) => $query->where(fn ($manual) => $manual
                ->where('cancel_at_period_end', true)
                ->orWhereDoesntHave('providerProfile.paymentCard', fn ($card) => $card->where('auto_renew', true))))
            ->whereHas('plan', fn ($plan) => $plan->where('price', '>', 0))
            ->with(['plan', 'providerProfile.user'])
            ->get();

        foreach ($subscriptions as $subscription) {
            $user = $subscription->providerProfile?->user;

            if (! $user) {
                continue;
            }

            $user->notify(new SubscriptionExpiringSoon($subscription));
            $subscription->update(['reminder_sent_at' => now()]);
        }

        $this->info("Sent {$subscriptions->count()} expiry reminder(s).");

        return self::SUCCESS;
    }
}
