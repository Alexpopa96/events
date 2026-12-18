<?php

namespace App\Http\Controllers\ClientEvents;

use App\Http\Controllers\Controller;
use App\Models\ClientEvent;
use App\Support\EventTypes;
use App\Support\Planning\PlanningEvent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Saves the questionnaire after every step, so leaving half way loses nothing. */
class Update extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $earliest = $request->input('date_precision') === 'month' ? today()->startOfMonth() : today();

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:60'],
            'event_type' => ['nullable', 'string', Rule::in(EventTypes::values())],
            'date_precision' => ['nullable', 'in:day,month', 'required_with:event_date'],
            'event_date' => ['nullable', 'date', 'after_or_equal:'.$earliest->toDateString()],
            'county_id' => ['nullable', 'integer', 'exists:counties,id'],
            'locality_id' => ['nullable', 'integer', Rule::exists('localities', 'id')->where('county_id', $request->input('county_id'))],
            'guest_count' => ['nullable', Rule::in(ClientEvent::GUEST_COUNTS)],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'budget_tier' => ['nullable', Rule::in(ClientEvent::BUDGET_TIERS)],
            'priority' => ['nullable', Rule::in(ClientEvent::PRIORITIES)],
            'notify_frequency' => ['nullable', Rule::in(ClientEvent::FREQUENCIES)],
        ], [
            'event_date.after_or_equal' => 'Alege o dată din viitor.',
        ]);

        $request->validate(['finish' => ['boolean'], 'leave' => ['boolean']]);

        $user = $request->user();
        $event = PlanningEvent::for($user) ?? new ClientEvent(['user_id' => $user->id]);
        abort_unless($event->user_id === $user->id, 403);

        $event->fill($data);

        if (blank($event->event_date)) {
            $event->date_precision = null;
        }

        // A new date starts the reminders over.
        if ($event->isDirty('event_date')) {
            $event->reminded_months = null;
        }

        if ($request->boolean('finish')) {
            $event->completed_at ??= now();
        }

        $event->save();

        if ($request->boolean('finish')) {
            return redirect()->route('home')->with('success', 'Gata! Am personalizat pagina pentru evenimentul tău.');
        }

        return $request->boolean('leave') ? redirect()->route('home') : back();
    }
}
