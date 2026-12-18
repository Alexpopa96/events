<?php

namespace App\Support\Planning;

use App\Models\ClientEvent;
use App\Support\EventTypes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

class Invitation
{
    /** What the client wrote, completed with what the event already tells. */
    public static function for(ClientEvent $event): array
    {
        $saved = $event->invitation ?? [];
        $data = $saved + [
            'title' => $event->event_type ? EventTypes::label($event->event_type) : 'Te invităm',
            'message' => 'Ne-ar bucura să fii alături de noi.',
            'date' => $event->date_precision === 'day' ? $event->event_date?->toDateString() : null,
            'time' => null,
            'venue' => null,
            'address' => null,
            'respond_by' => null,
            'hosts' => null,
            'godparents' => null,
            'names' => [],
            'locations' => [],
            'photo' => null,
        ];

        return $data + [
            'photo_url' => $data['photo'] ? Storage::disk('public')->url($data['photo']) : null,
            'date_label' => $data['date'] ? Carbon::parse($data['date'])->locale('ro')->translatedFormat('l, j F Y') : null,
            'respond_by_label' => $data['respond_by'] ? Carbon::parse($data['respond_by'])->locale('ro')->translatedFormat('j F Y') : null,
            'saved' => $saved !== [],
        ];
    }

    /** Answers are taken until the deadline, or else until the day of the event. */
    public static function isClosed(array $invitation): bool
    {
        $last = $invitation['respond_by'] ?? $invitation['date'];

        return $last !== null && Carbon::parse($last)->lt(today());
    }
}
