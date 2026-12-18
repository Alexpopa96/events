<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\ProviderSubscription;
use App\Notifications\SubscriptionRenewalFailed;
use Illuminate\Support\Facades\DB;

/**
 * Charges the saved card for the next period of a subscription. The charge is simulated: a real
 * processor would be called where the card is asked whether it declines.
 */
class RecurringBilling
{
    public const RENEWED = 'renewed';

    public const DECLINED = 'declined';

    /** Null when this subscription is not one to renew. */
    public static function renew(ProviderSubscription $subscription): ?string
    {
        if (! Billing::isSimulated()) {
            return null;
        }

        return DB::transaction(function () use ($subscription) {
            // Locked and read again, so two runs can never charge the same period twice.
            $current = ProviderSubscription::lockForUpdate()->find($subscription->id);
            $profile = $current?->providerProfile;
            $card = $profile?->paymentCard;

            if (! $current?->isOpen() || ! $current->ends_at || $current->cancel_at_period_end || $current->plan->isFree() || ! $card?->auto_renew) {
                return null;
            }

            if ($card->declines()) {
                // Told once; the next runs keep trying until the period ends.
                if ($current->status !== 'past_due') {
                    $current->update(['status' => 'past_due']);
                    $profile->user?->notify(new SubscriptionRenewalFailed($current));
                }

                return self::DECLINED;
            }

            $from = $current->ends_at->isFuture() ? $current->ends_at : now();
            $current->update(['status' => 'expired']);

            Invoice::issueFor($profile->subscriptions()->create([
                'subscription_plan_id' => $current->subscription_plan_id,
                'status' => 'active',
                'billing_period' => $current->billing_period,
                'starts_at' => $from,
                'ends_at' => $current->billing_period === 'yearly' ? $from->copy()->addYear() : $from->copy()->addMonth(),
            ]));

            return self::RENEWED;
        });
    }
}
