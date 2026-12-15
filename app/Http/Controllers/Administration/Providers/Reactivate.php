<?php

namespace App\Http\Controllers\Administration\Providers;

use App\Http\Controllers\Controller;
use App\Models\ProviderProfile;
use App\Notifications\ProviderReactivated;
use Illuminate\Http\RedirectResponse;

class Reactivate extends Controller
{
    public function __invoke(ProviderProfile $provider): RedirectResponse
    {
        // Only undoes the owner's own closing: an account blocked from "Utilizatori" stays blocked.
        if ($provider->suspension_reason === ProviderProfile::CLOSED_BY_OWNER) {
            $provider->user->forceFill(['status' => true])->save();
            $provider->suspension_reason = null;
        }

        $provider->update([
            'status' => 'active',
            'approved_at' => now(),
        ]);

        $provider->user->notify(new ProviderReactivated($provider));

        return redirect()
            ->back()
            ->with('success', ['message' => 'Furnizorul a fost reactivat.']);
    }
}
