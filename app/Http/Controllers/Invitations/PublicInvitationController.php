<?php

namespace App\Http\Controllers\Invitations;

use App\Http\Controllers\Controller;
use App\Models\ClientEvent;
use App\Models\EventGuest;
use App\Support\Planning\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The one link of a paid invitation, for sending to a whole group: whoever opens it adds themselves. */
class PublicInvitationController extends Controller
{
    private const GUEST_LIMIT = 1000;

    public function show(string $token): Response
    {
        [$event, $design] = $this->find($token);
        $invitation = Invitation::for($event);

        return Inertia::render('Invitation/Public', [
            'token' => $token,
            'invitation' => $invitation,
            'design' => $design->card(),
            'closed' => Invitation::isClosed($invitation),
        ]);
    }

    public function respond(Request $request, string $token): RedirectResponse
    {
        [$event] = $this->find($token);
        abort_if(Invitation::isClosed(Invitation::for($event)), 403, 'Nu se mai primesc răspunsuri.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::in([EventGuest::YES, EventGuest::NO])],
            'attending' => ['required', 'integer', 'min:1', 'max:10'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['name.required' => 'Scrie numele tău.']);

        abort_if($event->guests()->count() >= self::GUEST_LIMIT, 422, 'Lista de invitați este plină.');

        $guest = $event->guests()->make([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'party_size' => $data['attending'],
            'note' => $data['note'] ?? null,
        ]);
        $guest->answer($data['status'], $data['attending']);

        // Their own link from here on: it is where the answer can be changed.
        return redirect()->route('invitation.show', $guest->token);
    }

    /** @return array{0: ClientEvent, 1: \App\Models\InvitationDesign} */
    private function find(string $token): array
    {
        $event = ClientEvent::where('invitation_public_token', $token)->firstOrFail();

        return [$event, $event->activeDesign() ?? abort(404)];
    }
}
