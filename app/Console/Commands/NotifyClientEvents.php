<?php

namespace App\Console\Commands;

use App\Models\ClientEvent;
use App\Models\Listing;
use App\Notifications\EventMatches;
use App\Notifications\EventReminder;
use App\Support\Listings\ListingFilters;
use App\Support\Listings\ListingQueryScope;
use App\Support\Personalization\ClientHome;
use App\Support\Personalization\Recommendations;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Daily: tells clients about new matching listings, at the pace they chose, and reminds them as the date nears. */
class NotifyClientEvents extends Command
{
    protected $signature = 'client-events:notify';

    protected $description = 'Notify clients about their event: new matching listings and reminders';

    /** Months before the event at which the client is reminded, closest first. */
    private const MILESTONES = [1, 3, 6, 9];

    public function handle(): int
    {
        $matches = $reminders = 0;

        ClientEvent::with('user')
            ->whereIn('notify_frequency', ['daily', 'weekly'])
            ->whereHas('user', fn (Builder $user) => $user->whereNotNull('email_verified_at'))
            ->chunkById(100, function (Collection $events) use (&$matches, &$reminders) {
                foreach ($events as $event) {
                    // Only the event the client is organising now.
                    if ($event->isPast() || $event->user->clientEvent?->id !== $event->id) {
                        continue;
                    }

                    $matches += (int) $this->sendMatches($event);
                    $reminders += (int) $this->sendReminder($event);
                }
            });

        $this->info("Sent {$matches} digest(s) and {$reminders} reminder(s).");

        return self::SUCCESS;
    }

    private function sendMatches(ClientEvent $event): bool
    {
        $categories = Recommendations::categoryIds($event);

        // The hour of slack keeps a weekly run from slipping to the eighth day.
        if (! $categories || ($event->notify_frequency === 'weekly' && $event->last_notified_at?->gt(now()->subWeek()->addHour()))) {
            return false;
        }

        $since = $event->last_notified_at ?? $event->created_at;

        $listings = Listing::query()
            ->publiclyVisible()
            ->where('published_at', '>', $since)
            ->whereIn('category_id', $categories)
            ->when($event->county_id, fn (Builder $query, int $county) => $query->servingCounties([$county]))
            ->when($event->event_type, fn (Builder $query, string $type) => ListingQueryScope::servesEventTypes($query, [$type]))
            ->with('providerProfile:id,company_name')
            ->latest('published_at')
            ->get();

        $listings = $this->withoutSavedSearchMatches($event, $listings);

        if ($listings->isEmpty()) {
            return false;
        }

        $event->user->notify(new EventMatches($listings));
        $event->update(['last_notified_at' => now()]);

        return true;
    }

    /** Saved searches send their own message; the same listing shouldn't arrive twice. */
    private function withoutSavedSearchMatches(ClientEvent $event, Collection $listings): Collection
    {
        foreach ($event->user->savedSearches as $search) {
            if ($listings->isEmpty()) {
                break;
            }

            $covered = ListingQueryScope::apply(
                Listing::query()->whereKey($listings->modelKeys()),
                ListingFilters::fromValidated($search->filters)
            )->pluck('id');

            $listings = $listings->except($covered->all());
        }

        return $listings;
    }

    private function sendReminder(ClientEvent $event): bool
    {
        $days = $event->daysLeft();

        // Nobody needs reminding in the first week after telling us.
        if ($days === null || $event->created_at->gt(now()->subWeek())) {
            return false;
        }

        $months = collect(self::MILESTONES)->first(fn (int $months) => $days <= $months * 30);

        if (! $months || ($event->reminded_months !== null && $event->reminded_months <= $months)) {
            return false;
        }

        $missing = ClientHome::plan($event->user, $event)->where('status', 'todo')->pluck('name')->all();

        if (! $missing) {
            return false;
        }

        $event->user->notify(new EventReminder($months, $missing));
        $event->update(['reminded_months' => $months]);

        return true;
    }
}
