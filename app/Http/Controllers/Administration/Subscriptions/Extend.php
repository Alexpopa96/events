<?php

namespace App\Http\Controllers\Administration\Subscriptions;

use App\Http\Controllers\Controller;
use App\Models\ProviderSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class Extend extends Controller
{
    public function __invoke(Request $request, ProviderSubscription $subscription): RedirectResponse
    {
        abort_unless($subscription->isOpen(), 422);

        $data = $request->validate([
            'ends_at' => ['required', 'date_format:Y-m-d', 'after:today'],
        ], [
            'ends_at.required' => 'Alege data de expirare.',
            'ends_at.after' => 'Data de expirare trebuie să fie în viitor.',
        ]);

        $endsAt = Carbon::parse($data['ends_at'])->endOfDay();

        $subscription->update([
            'status' => 'active',
            'ends_at' => $endsAt,
            'cancel_at_period_end' => false,
            // The renewal reminder has to fire again for the new end date.
            'reminder_sent_at' => null,
        ]);

        return back()->with('success', ['message' => "Abonamentul expiră acum la {$endsAt->format('d.m.Y')}."]);
    }
}
