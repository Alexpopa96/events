<?php

namespace App\Http\Controllers;

use App\Models\ProviderProfile;
use Illuminate\Contracts\View\View;

/**
 * Turning the free day reminders off from the email. Opening the link only asks: mail scanners
 * follow links, so nothing changes until the button (or the mail client) posts.
 */
class UnsubscribeReminders extends Controller
{
    public function show(ProviderProfile $providerProfile): View
    {
        return view('reminders.unsubscribe', ['done' => ! $providerProfile->promotion_reminders]);
    }

    public function store(ProviderProfile $providerProfile): View
    {
        $providerProfile->forceFill(['promotion_reminders' => false])->save();

        return view('reminders.unsubscribe', ['done' => true]);
    }
}
