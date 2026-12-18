<?php

namespace App\Http\Controllers\Administration\InvitationShop;

use App\Http\Controllers\Controller;
use App\Models\InvitationOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function confirm(Request $request, InvitationOrder $invitationOrder): RedirectResponse
    {
        abort_unless($invitationOrder->confirm($request->user()), 422, 'Comanda a fost deja procesată.');

        return back()->with('success', ['message' => 'Plata a fost confirmată și invitația este activă.']);
    }

    public function reject(Request $request, InvitationOrder $invitationOrder): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
        abort_unless($invitationOrder->reject($request->user(), $note), 422, 'Comanda a fost deja procesată.');

        return back()->with('success', ['message' => 'Comanda a fost respinsă.']);
    }
}
