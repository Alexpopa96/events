<?php

namespace App\Http\Controllers\Administration\EventTypes;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Models\Listing;
use App\Notifications\EventTypeRejected;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Reject extends Controller
{
    /** The type is only a tag, so it is taken off the listings and they carry on. */
    public function __invoke(Request $request, EventType $eventType): RedirectResponse
    {
        abort_unless($eventType->approval_status === EventType::PENDING, 409, 'Tipul de eveniment nu așteaptă aprobare.');

        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        // Collected first: once the tag is gone the listings no longer point to their providers.
        $users = $eventType->interestedUsers();

        $eventType->update(['approval_status' => EventType::REJECTED]);

        Listing::whereJsonContains('event_types', $eventType->value)->get()->each(
            fn (Listing $listing) => $listing->update(['event_types' => array_values(array_diff($listing->event_types, [$eventType->value]))])
        );

        $users->each->notify(new EventTypeRejected($eventType, $data['reason']));

        return back()->with('success', ['message' => 'Tipul de eveniment a fost respins.']);
    }
}
