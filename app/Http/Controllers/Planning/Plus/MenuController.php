<?php

namespace App\Http\Controllers\Planning\Plus;

use App\Http\Controllers\Controller;
use App\Models\EventGuest;
use App\Support\Planning\Menus;
use App\Support\Planning\PlusEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function index(Request $request): Response
    {
        $event = PlusEvent::require($request->user());

        return Inertia::render('Client/Planning/Menu', [
            'options' => Menus::options($event),
            'totals' => Menus::totals($event),
            'guests' => $event->guests()->where('status', '!=', EventGuest::NO)->orderBy('name')->get()
                ->map(fn (EventGuest $guest) => [
                    'id' => $guest->id,
                    'name' => $guest->name,
                    'seats' => $guest->seats(),
                    // A choice of an option since removed no longer counts.
                    'menu' => (object) collect($guest->menu)->only(Menus::options($event))->all(),
                ]),
        ]);
    }

    public function options(Request $request): RedirectResponse
    {
        $event = PlusEvent::require($request->user());
        $options = $request->validate([
            'options' => ['present', 'array', 'max:8'],
            'options.*' => ['required', 'string', 'max:40', 'distinct', 'not_regex:/[.*]/'],
        ], ['options.*.not_regex' => 'Fără puncte sau asteriscuri în nume.'])['options'];

        // The default menu is always there, so it is not one of the choices.
        $event->update(['menu_options' => array_values(array_filter($options, fn (string $option) => ! Menus::isDefault($option)))]);

        return back();
    }

    /** What the organiser was told by phone, or corrects. */
    public function guest(Request $request, EventGuest $guest): RedirectResponse
    {
        $event = PlusEvent::require($request->user());
        abort_unless($guest->client_event_id === $event->id, 403);

        $input = $request->validate(['menu' => ['present', 'array'], 'menu.*' => ['nullable', 'integer', 'min:0', 'max:20']])['menu'];
        $guest->update(['menu' => Menus::portions($event, $input, $guest->seats())]);

        return back();
    }
}
