<?php

namespace App\Support\Nomenclatures;

use App\Models\EventType;
use App\Support\EventTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Validates the admin's add / edit form for an event type. */
class EventTypeForm
{
    public static function validate(Request $request, ?EventType $type = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', 'regex:/\pL/u'],
            'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ]);

        $label = Str::squish($data['name']);
        $existing = EventType::findByName($label, $type?->id);

        // A rejected proposal with the same name is brought back by Store.
        if ($existing && ($type || $existing->approval_status !== EventType::REJECTED)) {
            throw ValidationException::withMessages(['name' => $existing->approval_status === EventType::PENDING
                ? 'Numele este deja propus și așteaptă aprobare.'
                : 'Există deja un tip de eveniment cu acest nume.']);
        }

        return [
            'label' => $label,
            'position' => $data['position'] ?? $type?->position ?? EventType::nextPosition(),
            'is_active' => $type?->value === EventTypes::OTHER || $data['is_active'],
        ];
    }
}
