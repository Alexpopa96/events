<?php

namespace App\Http\Controllers\Administration\EventTypes;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Approve extends Controller
{
    /** The label may be corrected; the stored value stays, listings already carry it. */
    public function __invoke(Request $request, EventType $eventType): RedirectResponse
    {
        abort_unless($eventType->approval_status === EventType::PENDING, 409, 'Tipul de eveniment nu așteaptă aprobare.');

        $label = Str::squish($request->validate(['name' => ['required', 'string', 'min:3', 'max:60', 'regex:/\pL/u']])['name']);

        $existing = EventType::where('approval_status', EventType::APPROVED)->pluck('label');

        if ($existing->contains(fn (string $other) => Str::slug($other) === Str::slug($label))) {
            throw ValidationException::withMessages(['name' => 'Există deja un tip de eveniment cu acest nume.']);
        }

        $eventType->approve(['label' => $label]);

        return back()->with('success', ['message' => 'Tipul de eveniment a fost aprobat.']);
    }
}
