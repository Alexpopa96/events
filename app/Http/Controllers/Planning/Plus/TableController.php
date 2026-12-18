<?php

namespace App\Http\Controllers\Planning\Plus;

use App\Http\Controllers\Controller;
use App\Models\EventGuest;
use App\Models\EventTable;
use App\Support\Planning\PlusEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TableController extends Controller
{
    private const LIMIT = 150;

    public function index(Request $request): Response
    {
        $event = PlusEvent::require($request->user());
        $guests = $event->guests()->where('status', '!=', EventGuest::NO)->orderBy('name')->get()
            ->map(fn (EventGuest $guest) => [
                'id' => $guest->id,
                'name' => $guest->name,
                'seats' => $guest->seats(),
                'table_id' => $guest->event_table_id,
                'confirmed' => $guest->status === EventGuest::YES,
            ]);

        return Inertia::render('Client/Planning/Tables', [
            'tables' => $event->tables()->orderBy('id')->get(['id', 'name', 'seats']),
            'guests' => $guests,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = PlusEvent::require($request->user());
        $data = $this->validated($request) + $request->validate(['count' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $count = (int) ($data['count'] ?? 1);
        $existing = $event->tables()->count();

        abort_if($existing + $count > self::LIMIT, 422, 'Prea multe mese.');

        for ($i = 1; $i <= $count; $i++) {
            // Several at once are numbered; a single one keeps the name given.
            $name = $count > 1 ? $data['name'].' '.($existing + $i) : $data['name'];
            $event->tables()->create(['name' => $name, 'seats' => $data['seats']]);
        }

        return back();
    }

    public function update(Request $request, EventTable $table): RedirectResponse
    {
        $this->authorizeTable($request, $table);
        $table->update($this->validated($request));

        return back();
    }

    public function destroy(Request $request, EventTable $table): RedirectResponse
    {
        $this->authorizeTable($request, $table);
        $table->delete();

        return back();
    }

    /** Puts a guest at a table, or takes them off it. */
    public function seat(Request $request, EventGuest $guest): RedirectResponse
    {
        $event = PlusEvent::require($request->user());
        abort_unless($guest->client_event_id === $event->id && $guest->status !== EventGuest::NO, 403);

        $id = $request->validate(['table_id' => ['nullable', 'integer']])['table_id'] ?? null;

        if ($id) {
            $table = $event->tables()->findOrFail($id);
            $taken = $table->guests()->whereKeyNot($guest->id)->get()->sum(fn (EventGuest $other) => $other->seats());

            if ($taken + $guest->seats() > $table->seats) {
                throw ValidationException::withMessages(['table_id' => "La {$table->name} nu mai sunt destule locuri."]);
            }
        }

        $guest->update(['event_table_id' => $id]);

        return back();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'seats' => ['required', 'integer', 'min:1', 'max:50'],
        ], ['name.required' => 'Dă un nume mesei.']);
    }

    private function authorizeTable(Request $request, EventTable $table): void
    {
        abort_unless($table->client_event_id === PlusEvent::require($request->user())->id, 403);
    }
}
