<?php

namespace App\Http\Controllers\Administration\PlusOrders;

use App\Http\Controllers\Controller;
use App\Models\PlusOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Reject extends Controller
{
    public function __invoke(Request $request, PlusOrder $plusOrder): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
        abort_unless($plusOrder->reject($request->user(), $note), 422, 'Comanda a fost deja procesată.');

        return back()->with('success', ['message' => 'Comanda a fost respinsă.']);
    }
}
