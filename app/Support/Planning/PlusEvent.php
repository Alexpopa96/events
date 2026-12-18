<?php

namespace App\Support\Planning;

use App\Models\ClientEvent;
use App\Models\User;

/** The planned event, only when the package was bought for it. */
class PlusEvent
{
    public static function require(User $user): ClientEvent
    {
        $event = PlanningEvent::require($user);
        abort_unless($event->hasPlus(), 403, 'Disponibil în pachetul Eveniment Plus.');

        return $event;
    }
}
