<?php

namespace App\Http\Controllers\Administration\Nomenclatures\EventTypes;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Support\EventTypes;
use Illuminate\Http\RedirectResponse;

class Destroy extends Controller
{
    public function __invoke(EventType $eventType): RedirectResponse
    {
        abort_unless($eventType->approval_status === EventType::APPROVED, 404);
        abort_if(
            EventTypes::isBuiltIn($eventType->value)
                || Listing::whereJsonContains('event_types', $eventType->value)->exists()
                || QuoteRequest::where('event_type', $eventType->value)->exists(),
            409,
            'Tipul de eveniment este folosit și nu poate fi șters. Îl poți dezactiva.',
        );

        $eventType->delete();

        return back()->with('success', ['message' => 'Tipul de eveniment a fost șters.']);
    }
}
