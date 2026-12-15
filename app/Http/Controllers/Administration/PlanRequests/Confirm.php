<?php

namespace App\Http\Controllers\Administration\PlanRequests;

use App\Http\Controllers\Controller;
use App\Models\PlanRequest;
use App\Notifications\PlanActivated;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class Confirm extends Controller
{
    /** The transfer arrived: the plan starts now and the invoice is issued. */
    public function __invoke(Request $request, PlanRequest $planRequest): RedirectResponse
    {
        $confirmed = DB::transaction(function () use ($request, $planRequest) {
            // Locked, so two staff members confirming at once don't start the plan twice.
            $locked = PlanRequest::whereKey($planRequest->id)->lockForUpdate()->first();

            if (! $locked->isPending()) {
                return false;
            }

            $locked->update(['status' => PlanRequest::CONFIRMED, 'decided_at' => now(), 'decided_by' => $request->user()->id]);
            $locked->providerProfile->switchToPlan($locked->plan, $locked->billing_period);

            return true;
        });

        if (! $confirmed) {
            return back()->with('error', ['message' => 'Cererea a fost deja tratată.']);
        }

        $planRequest->providerProfile->user->notify(new PlanActivated($planRequest->load('plan')));

        return back()->with('success', ['message' => "Planul {$planRequest->plan->name} este activ pentru {$planRequest->providerProfile->company_name}."]);
    }
}
