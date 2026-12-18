<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\EventGuest;
use App\Support\Planning\Invitation;
use App\Support\Planning\PlanningEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class GuestController extends Controller
{
    private const LIMIT = 1000;

    public function index(Request $request): Response
    {
        $event = PlanningEvent::for($request->user());

        if (! $event) {
            return Inertia::render('Client/Planning/Guests', ['hasEvent' => false]);
        }

        $guests = $event->guests()->orderBy('name')->get();

        return Inertia::render('Client/Planning/Guests', [
            'hasEvent' => true,
            'invitation' => Invitation::for($event),
            'design' => $event->activeDesign()?->card(),
            'editorUrl' => ($event->invitation['locations'] ?? null) && $event->invitationDesign
                ? route('shop.show', $event->invitationDesign->slug)
                : null,
            'guests' => $guests->map(fn (EventGuest $guest) => [
                ...$guest->only(['id', 'name', 'phone', 'party_size', 'status', 'attending', 'note']),
                'link' => route('invitation.show', $guest->token),
            ]),
            'stats' => [
                'invited' => (int) $guests->sum('party_size'),
                'confirmed' => (int) $guests->sum('attending'),
                'pending' => (int) $guests->where('status', EventGuest::PENDING)->sum('party_size'),
                'declined' => (int) $guests->where('status', EventGuest::NO)->sum('party_size'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = PlanningEvent::require($request->user());
        abort_if($event->guests()->count() >= self::LIMIT, 422, 'Lista de invitați este plină.');

        $event->guests()->create($this->validated($request));

        return back();
    }

    public function update(Request $request, EventGuest $guest): RedirectResponse
    {
        $this->authorizeGuest($request, $guest);

        $data = $this->validated($request);
        $answer = $request->validate([
            'status' => ['required', Rule::in([EventGuest::PENDING, EventGuest::YES, EventGuest::NO])],
            'attending' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $guest->fill($data);
        $guest->answer($answer['status'], $answer['attending'] ?? null);

        return back();
    }

    public function destroy(Request $request, EventGuest $guest): RedirectResponse
    {
        $this->authorizeGuest($request, $guest);
        $guest->delete();

        return back();
    }

    public function invitation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:1000'],
            'date' => ['nullable', 'date'],
            'time' => ['nullable', 'date_format:H:i'],
            'venue' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:250'],
            'respond_by' => ['nullable', 'date'],
        ], ['title.required' => 'Dă un titlu invitației.']);

        $event = PlanningEvent::require($request->user());
        // Merged, so the photo and hosts written in the shop editor stay.
        $event->update(['invitation' => $data + ($event->invitation ?? [])]);

        return back()->with('success', ['message' => 'Invitația a fost salvată.']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'party_size' => ['required', 'integer', 'min:1', 'max:20'],
        ], ['name.required' => 'Scrie numele invitatului.']);
    }

    private function authorizeGuest(Request $request, EventGuest $guest): void
    {
        abort_unless($guest->client_event_id === PlanningEvent::require($request->user())->id, 403);
    }
}
