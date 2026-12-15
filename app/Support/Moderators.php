<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifications;

/**
 * Who hears about content waiting for approval: the support inbox when one is
 * configured (MAIL_SUPPORT_ADDRESS), otherwise every admin.
 */
class Moderators
{
    public static function notify(Notification $notification): void
    {
        if ($address = config('mail.support_address')) {
            Notifications::route('mail', $address)->notify($notification);

            return;
        }

        Notifications::send(User::role('admin')->get(), $notification);
    }
}
