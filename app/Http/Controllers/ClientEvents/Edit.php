<?php

namespace App\Http\Controllers\ClientEvents;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\County;
use App\Support\EventTypes;
use App\Support\Planning\PlanningEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Edit extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $event = PlanningEvent::for($request->user());

        // The answers belong to whoever created the event.
        if ($event && $event->user_id !== $request->user()->id) {
            return redirect()->route('planning.checklist')->with('success', ['message' => 'Doar organizatorul poate modifica detaliile acestui eveniment.']);
        }

        // A date that has passed can't be saved again, so it is asked anew.
        $keepDate = $event && ! $event->isPast();

        return Inertia::render('Client/MyEvent', [
            'answers' => [
                'name' => $event?->name,
                'event_type' => $event?->event_type,
                'event_date' => $keepDate ? $event->event_date?->toDateString() : null,
                'date_precision' => $keepDate ? $event->date_precision : null,
                'county_id' => $event?->county_id,
                'locality_id' => $event?->locality_id,
                'guest_count' => $event?->guest_count,
                'category_ids' => $event?->category_ids ?? [],
                'budget_tier' => $event?->budget_tier,
                'priority' => $event?->priority,
                'notify_frequency' => $event?->notify_frequency,
            ],
            'completed' => $event?->completed_at !== null,
            'eventTypes' => EventTypes::options(),
            'categories' => Category::where('is_active', true)
                ->whereNull('parent_id')
                ->orderBy('position')
                ->get(['id', 'name', 'slug']),
            'counties' => County::orderBy('name')->get(['id', 'name']),
            'guestCounts' => ClientEvent::GUEST_COUNTS,
        ]);
    }
}
