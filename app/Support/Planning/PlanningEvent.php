<?php

namespace App\Support\Planning;

use App\Models\ClientEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * A client can organise several events, their own and ones they joined.
 * Everything personal follows the one they have selected.
 */
class PlanningEvent
{
    /** Events the client may open. */
    public static function accessible(User $user): Builder
    {
        return ClientEvent::where(fn (Builder $query) => $query
            ->where('user_id', $user->id)
            ->orWhereHas('members', fn (Builder $member) => $member->where('user_id', $user->id)->whereNotNull('accepted_at')));
    }

    /** The selected event; failing that the latest one they joined, then their latest own. */
    public static function for(User $user): ?ClientEvent
    {
        $selected = $user->current_client_event_id ? self::accessible($user)->find($user->current_client_event_id) : null;

        return $selected
            ?? self::accessible($user)->where('user_id', '!=', $user->id)->latest('id')->first()
            ?? self::accessible($user)->latest('id')->first();
    }

    public static function require(User $user): ClientEvent
    {
        return self::for($user) ?? abort(404);
    }

    public static function select(User $user, ClientEvent $event): void
    {
        $user->forceFill(['current_client_event_id' => $event->id])->saveQuietly();
    }
}
