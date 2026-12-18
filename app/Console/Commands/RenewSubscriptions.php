<?php

namespace App\Console\Commands;

use App\Models\ProviderSubscription;
use App\Support\RecurringBilling;
use Illuminate\Console\Command;

class RenewSubscriptions extends Command
{
    protected $signature = 'subscriptions:renew';

    protected $description = 'Charge saved cards for subscriptions that end within a day';

    public function handle(): int
    {
        $results = ProviderSubscription::query()
            ->whereIn('status', ['active', 'past_due'])
            ->whereNotNull('ends_at')
            ->whereBetween('ends_at', [now()->subDay(), now()->addDay()])
            ->get()
            ->map(fn (ProviderSubscription $subscription) => RecurringBilling::renew($subscription))
            ->countBy();

        $this->info('Renewed '.$results->get(RecurringBilling::RENEWED, 0).', declined '.$results->get(RecurringBilling::DECLINED, 0).'.');

        return self::SUCCESS;
    }
}
