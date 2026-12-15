<?php

namespace App\Http\Controllers\Administration\PlanRequests;

use App\Http\Controllers\Controller;
use App\Models\PlanRequest;
use App\Notifications\PlanRequestRejected;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Reject extends Controller
{
    public function __invoke(Request $request, PlanRequest $planRequest): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:500']]);

        abort_unless($planRequest->isPending(), 409, 'Cererea a fost deja tratată.');

        $planRequest->update([
            'status' => PlanRequest::REJECTED,
            'note' => $data['note'] ?? null,
            'decided_at' => now(),
            'decided_by' => $request->user()->id,
        ]);

        $planRequest->providerProfile->user->notify(new PlanRequestRejected($planRequest->load('plan')));

        return back()->with('success', ['message' => 'Cererea a fost respinsă.']);
    }
}
