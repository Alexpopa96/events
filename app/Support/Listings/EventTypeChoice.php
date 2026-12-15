<?php

namespace App\Support\Listings;

use App\Models\EventType;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\NewEventTypeProposed;
use App\Support\EventTypes;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Same idea as CategoryChoice, for a listing's event types: the public ones,
 * or a new one that stays private until an admin approves it.
 */
class EventTypeChoice
{
    /** Public types, plus the provider's pending proposals and whatever the listing already carries. */
    public static function options(ProviderProfile $profile, array $current = []): array
    {
        $extra = EventType::query()
            ->where(fn ($query) => $query
                ->where(fn ($query) => $query
                    ->where('approval_status', EventType::PENDING)
                    ->where(fn ($query) => $query
                        ->where('proposed_by_provider_id', $profile->id)
                        ->orWhereIn('value', $current)))
                // Disabled by the admin after the listing was tagged with it.
                ->orWhere(fn ($query) => $query
                    ->where('approval_status', EventType::APPROVED)
                    ->where('is_active', false)
                    ->whereIn('value', $current)))
            ->oldest('id')
            ->get()
            ->map(fn (EventType $type) => [
                'value' => $type->value,
                'label' => $type->label,
                'pending' => $type->approval_status === EventType::PENDING,
            ]);

        return [...EventTypes::options(), ...$extra];
    }

    public static function rules(ProviderProfile $profile, array $current = []): array
    {
        return [
            'event_types' => ['nullable', 'array'],
            'event_types.*' => ['string', Rule::in(array_column(self::options($profile, $current), 'value'))],
            'new_event_type' => [
                'nullable', 'string', 'min:3', 'max:60', 'regex:/\pL/u',
                function (string $attribute, mixed $value, Closure $fail) {
                    $type = EventType::findByName($value);

                    if ($type?->approval_status === EventType::REJECTED) {
                        $fail('Acest tip de eveniment nu a fost aprobat. Alege unul din listă.');
                    } elseif ($type?->approval_status === EventType::APPROVED && ! $type->is_active) {
                        $fail('Acest tip de eveniment nu este disponibil. Alege unul din listă.');
                    }
                },
            ],
        ];
    }

    /** Replaces the `new_event_type` text with the value of the matching or newly proposed type. */
    public static function apply(array $data, ProviderProfile $profile): array
    {
        $label = Str::squish($data['new_event_type'] ?? '');
        unset($data['new_event_type']);

        if ($label === '') {
            return $data;
        }

        $type = EventType::findByName($label);

        if (! $type) {
            $type = EventType::create([
                'value' => Str::slug($label),
                'label' => Str::ucfirst($label),
                'position' => EventType::nextPosition(),
                'approval_status' => EventType::PENDING,
                'proposed_by_provider_id' => $profile->id,
            ]);

            User::role('admin')->get()->each->notify(new NewEventTypeProposed($type, $profile));
        }

        $value = $type->value;

        $data['event_types'] = array_values(array_unique([...($data['event_types'] ?? []), $value]));

        return $data;
    }
}
