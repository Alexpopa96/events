<?php

namespace App\Http\Controllers\QuoteRequests;

use App\Support\Planning\PlanningEvent;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\County;
use App\Support\EventTypes;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Create extends Controller
{
    public function __invoke(Request $request): Response
    {
        $event = PlanningEvent::for($request->user());

        return Inertia::render('QuoteRequests/Create', [
            'categories' => Category::where('is_active', true)
                ->whereNull('parent_id')
                ->orderBy('position')
                ->get(['id', 'name', 'slug']),
            'counties' => County::orderBy('name')->get(['id', 'name']),
            'eventTypes' => EventTypes::options(),
            // What the client already told us about their event.
            'prefill' => array_filter([
                'phone' => $request->user()->phone,
            ]) + ($event ? array_filter([
                'event_type' => $event->event_type,
                'event_date' => $event->upcomingDay(),
                'county_id' => $event->county_id,
                'locality_id' => $event->locality_id,
                'guest_count' => $event->guest_count,
                'category_ids' => array_slice($event->category_ids ?? [], 0, 5),
            ]) : []),
        ]);
    }
}
