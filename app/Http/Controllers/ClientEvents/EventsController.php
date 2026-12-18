<?php

namespace App\Http\Controllers\ClientEvents;

use App\Http\Controllers\Controller;
use App\Models\ClientEvent;
use App\Models\InvitationOrder;
use App\Models\PlusOrder;
use App\Support\Planning\PlanningEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** A client's list of events: adding one, choosing which to work on, removing one. */
class EventsController extends Controller
{
    private const LIMIT = 10;

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        // One started and left blank is picked up again instead of piling up empty ones.
        $event = $user->events()
            ->whereNull('event_type')->whereNull('completed_at')->whereNull('plus_at')
            ->whereDoesntHave('guests')->whereDoesntHave('expenses')
            ->first();

        if (! $event) {
            if ($user->events()->count() >= self::LIMIT) {
                throw ValidationException::withMessages(['event' => 'Poți avea cel mult '.self::LIMIT.' evenimente.']);
            }

            $event = $user->events()->create();
        }

        PlanningEvent::select($user, $event);

        return redirect()->route('my-event.edit');
    }

    public function select(Request $request, int $event): RedirectResponse
    {
        $user = $request->user();
        PlanningEvent::select($user, PlanningEvent::accessible($user)->findOrFail($event));

        return back();
    }

    public function destroy(Request $request, ClientEvent $event): RedirectResponse
    {
        abort_unless($event->user_id === $request->user()->id, 403);

        // What was paid for, or is waiting to be confirmed, must not vanish with the event.
        $ordered = $event->hasPlus()
            || $event->plusOrders()->whereIn('status', [PlusOrder::PENDING, PlusOrder::CONFIRMED])->exists()
            || $event->invitationOrders()->whereIn('status', [InvitationOrder::PENDING, InvitationOrder::CONFIRMED])->exists();

        if ($ordered) {
            throw ValidationException::withMessages(['event' => 'Evenimentul are o comandă plătită sau în așteptare și nu poate fi șters.']);
        }

        $event->delete();
        Storage::disk('local')->deleteDirectory("event-photos/{$event->id}");
        Storage::disk('public')->deleteDirectory("invitation-photos/{$event->id}");

        return back()->with('success', ['message' => 'Evenimentul a fost șters.']);
    }
}
