<?php

namespace App\Http\Controllers\Provider\Subscription;

use App\Http\Controllers\Controller;
use App\Models\PlanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CancelRequest extends Controller
{
    /** Withdraws a request that is still waiting for its transfer. */
    public function __invoke(Request $request, PlanRequest $planRequest): RedirectResponse
    {
        abort_unless($planRequest->provider_profile_id === $request->user()->providerProfile?->id, 403);
        abort_unless($planRequest->isPending(), 409, 'Cererea nu mai poate fi anulată.');

        $planRequest->update(['status' => PlanRequest::CANCELED, 'decided_at' => now()]);

        return redirect()->route('provider.subscription.index')->with('success', ['message' => 'Cererea a fost anulată.']);
    }
}
