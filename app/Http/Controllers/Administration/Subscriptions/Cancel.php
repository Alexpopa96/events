<?php

namespace App\Http\Controllers\Administration\Subscriptions;

use App\Http\Controllers\Controller;
use App\Models\ProviderSubscription;
use Illuminate\Http\RedirectResponse;

class Cancel extends Controller
{
    public function __invoke(ProviderSubscription $subscription): RedirectResponse
    {
        abort_unless($subscription->isOpen(), 422);

        $subscription->update(['status' => 'canceled']);

        return back()->with('success', ['message' => 'Abonamentul a fost anulat.']);
    }
}
