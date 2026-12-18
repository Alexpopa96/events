<?php

namespace App\Support\Planning;

use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\EventTask;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The to-do list each type of event starts with. */
class Checklist
{
    /** [key, title, months before the event, category slug] */
    private const TEMPLATES = [
        'nunta' => [
            ['budget', 'Stabiliți bugetul', 12, null],
            ['guests', 'Faceți lista de invitați', 12, null],
            ['venue', 'Rezervați localul', 12, 'restaurant'],
            ['planner', 'Alegeți un wedding planner', 11, 'wedding-planner'],
            ['photo', 'Rezervați fotograful', 9, 'fotograf'],
            ['video', 'Rezervați videograful', 9, 'videograf'],
            ['music', 'Alegeți formația sau DJ-ul', 9, 'formatie'],
            ['outfits', 'Alegeți ținutele', 6, null],
            ['decor', 'Comandați decorul', 5, 'decor'],
            ['flowers', 'Alegeți florile', 4, 'florist'],
            ['invitations', 'Trimiteți invitațiile', 3, 'invitatii'],
            ['cake', 'Comandați tortul', 2, 'torturi'],
            ['rings', 'Cumpărați verighetele', 2, null],
            ['beauty', 'Programați machiajul și coafura', 2, 'machiaj'],
            ['menu', 'Confirmați meniul', 1, null],
            ['seating', 'Așezați invitații la mese', 1, null],
            ['confirm', 'Reconfirmați toți furnizorii', 0, null],
        ],
        'botez' => [
            ['budget', 'Stabiliți bugetul', 6, null],
            ['church', 'Stabiliți biserica și ora', 5, null],
            ['venue', 'Rezervați localul', 5, 'restaurant'],
            ['photo', 'Rezervați fotograful', 4, 'fotograf'],
            ['music', 'Alegeți muzica', 3, 'dj'],
            ['invitations', 'Trimiteți invitațiile', 2, 'invitatii'],
            ['decor', 'Comandați decorul', 2, 'decor'],
            ['cake', 'Comandați tortul', 1, 'torturi'],
            ['outfit', 'Pregătiți trusoul și hainele', 1, null],
            ['confirm', 'Reconfirmați toți furnizorii', 0, null],
        ],
        'corporate' => [
            ['budget', 'Aprobați bugetul', 4, null],
            ['venue', 'Rezervați locația', 3, 'salon-evenimente'],
            ['agenda', 'Stabiliți agenda', 2, null],
            ['sound', 'Rezervați sonorizarea', 2, 'sonorizare'],
            ['photo', 'Rezervați fotograful', 2, 'fotograf'],
            ['guests', 'Trimiteți invitațiile', 1, null],
            ['confirm', 'Reconfirmați toți furnizorii', 0, null],
        ],
        'altul' => [
            ['budget', 'Stabiliți bugetul', 4, null],
            ['guests', 'Faceți lista de invitați', 3, null],
            ['venue', 'Rezervați locația', 3, 'salon-evenimente'],
            ['music', 'Alegeți muzica', 2, 'dj'],
            ['photo', 'Rezervați fotograful', 2, 'fotograf'],
            ['invitations', 'Trimiteți invitațiile', 1, 'invitatii'],
            ['cake', 'Comandați tortul', 1, 'torturi'],
            ['confirm', 'Reconfirmați toți furnizorii', 0, null],
        ],
    ];

    /** The event's to-do list with due dates, soonest first. */
    public static function tasks(ClientEvent $event): Collection
    {
        self::sync($event);

        $booked = Bookings::categorySlugs($event);
        $categories = Category::where('is_active', true)->pluck('slug')->flip();

        return $event->tasks()->get()->map(function (EventTask $task) use ($event, $booked, $categories) {
            $due = $task->due_date
                ?? ($task->months_before !== null ? $event->event_date?->copy()->subMonthsNoOverflow($task->months_before) : null);
            $auto = $task->category_slug && in_array($task->category_slug, $booked, true);

            return [
                'id' => $task->id,
                'title' => $task->title,
                'category_slug' => $categories->has($task->category_slug) ? $task->category_slug : null,
                'months_before' => $task->months_before,
                'due_date' => $due?->toDateString(),
                'due_label' => $due?->locale('ro')->translatedFormat('j M Y'),
                'overdue' => (bool) $due?->lt(today()),
                'soon' => (bool) $due?->between(today(), today()->addDays(30)),
                'done' => $auto || $task->done_at !== null,
                // Ticked because an offer was accepted, so it can't be unticked by hand.
                'booked' => $auto,
                'custom' => $task->key === null,
            ];
        })->sortBy([
            fn (array $a, array $b) => ($a['due_date'] ?? '9999') <=> ($b['due_date'] ?? '9999'),
            fn (array $a, array $b) => ($b['months_before'] ?? -1) <=> ($a['months_before'] ?? -1),
        ])->values();
    }

    /** Builds the list on the first visit, and again when the type of event changes. */
    public static function sync(ClientEvent $event): void
    {
        $type = isset(self::TEMPLATES[$event->event_type]) ? $event->event_type : 'altul';

        if ($event->checklist_type === $type) {
            return;
        }

        DB::transaction(function () use ($event, $type) {
            $current = ClientEvent::lockForUpdate()->find($event->id);

            if ($current->checklist_type !== $type) {
                // What the client added or already ticked stays.
                $current->tasks()->whereNotNull('key')->whereNull('done_at')->delete();
                $kept = $current->tasks()->pluck('key')->all();

                foreach (self::TEMPLATES[$type] as [$key, $title, $months, $category]) {
                    if (! in_array($key, $kept, true)) {
                        $current->tasks()->create(['key' => $key, 'title' => $title, 'months_before' => $months, 'category_slug' => $category]);
                    }
                }

                $current->update(['checklist_type' => $type]);
            }
        });

        $event->refresh();
    }
}
