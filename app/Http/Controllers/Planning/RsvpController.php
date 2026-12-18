<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\EventGuest;
use App\Support\Planning\Invitation;
use App\Support\Planning\Menus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** The public page of one guest's invitation; the token in the link is the only key. */
class RsvpController extends Controller
{
    public function show(EventGuest $guest): Response
    {
        $invitation = Invitation::for($guest->event);

        return Inertia::render('Invitation/Show', [
            'token' => $guest->token,
            'invitation' => $invitation,
            'guest' => $guest->only(['name', 'party_size', 'status', 'attending', 'note']) + ['menu' => (object) ($guest->menu ?? [])],
            'menuOptions' => Menus::options($guest->event),
            'closed' => Invitation::isClosed($invitation),
            'design' => $guest->event->activeDesign()?->card(),
        ]);
    }

    public function respond(Request $request, EventGuest $guest): RedirectResponse
    {
        abort_if(Invitation::isClosed(Invitation::for($guest->event)), 403, 'Nu se mai primesc răspunsuri.');

        $data = $request->validate([
            'status' => ['required', Rule::in([EventGuest::YES, EventGuest::NO])],
            'attending' => ['nullable', 'integer', 'min:1', 'max:'.$guest->party_size],
            'note' => ['nullable', 'string', 'max:500'],
            'menu' => ['nullable', 'array'],
            'menu.*' => ['nullable', 'integer', 'min:0', 'max:20'],
        ]);

        // Checked before anything is saved; without options there is nothing to overwrite.
        if ($data['status'] === EventGuest::YES && Menus::options($guest->event)) {
            $guest->menu = Menus::portions($guest->event, $data['menu'] ?? [], (int) ($data['attending'] ?? $guest->party_size));
        }

        $guest->note = $data['note'] ?? null;
        $guest->answer($data['status'], $data['attending'] ?? null);

        return back();
    }
}
