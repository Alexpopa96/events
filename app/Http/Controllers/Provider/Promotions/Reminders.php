<?php

namespace App\Http\Controllers\Provider\Promotions;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Turns the free day reminders on or off. */
class Reminders extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean']]);

        $request->user()->providerProfile->forceFill(['promotion_reminders' => $data['enabled']])->save();

        return back()->with('success', ['message' => $data['enabled'] ? 'Mementourile sunt pornite.' : 'Mementourile sunt oprite.']);
    }
}
