<?php

namespace App\Http\Controllers\Administration\Nomenclatures\EventTypes;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Support\Nomenclatures\EventTypeForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Update extends Controller
{
    /** The stored value stays, listings and quote requests already carry it. */
    public function __invoke(Request $request, EventType $eventType): RedirectResponse
    {
        abort_unless($eventType->approval_status === EventType::APPROVED, 404);

        $eventType->update(EventTypeForm::validate($request, $eventType));

        return back()->with('success', ['message' => 'Tipul de eveniment a fost actualizat.']);
    }
}
