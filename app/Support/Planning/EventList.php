<?php

namespace App\Support\Planning;

use App\Models\ClientEvent;
use App\Models\User;

/** What the event switcher shows. */
class EventList
{
    public static function for(User $user): array
    {
        return [
            'currentId' => PlanningEvent::for($user)?->id,
            'items' => PlanningEvent::accessible($user)->orderBy('id')->get()->map(fn (ClientEvent $event) => [
                'id' => $event->id,
                'label' => $event->label(),
                'type' => $event->event_type,
                'date' => $event->event_date?->locale('ro')->translatedFormat($event->date_precision === 'month' ? 'F Y' : 'j F Y'),
                'event_date' => $event->date_precision === 'day' && $event->event_date?->isFuture() ? $event->event_date->toDateString() : null,
                'guest_count' => $event->guest_count,
                'plus' => $event->hasPlus(),
                'owned' => $event->user_id === $user->id,
            ])->all(),
        ];
    }
}
