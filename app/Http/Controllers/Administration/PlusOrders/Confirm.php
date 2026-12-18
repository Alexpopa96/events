<?php

namespace App\Http\Controllers\Administration\PlusOrders;

use App\Http\Controllers\Controller;
use App\Models\PlusOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Confirm extends Controller
{
    public function __invoke(Request $request, PlusOrder $plusOrder): RedirectResponse
    {
        abort_unless($plusOrder->confirm($request->user()), 422, 'Comanda a fost deja procesată.');

        return back()->with('success', ['message' => 'Plata a fost confirmată și pachetul este activ.']);
    }
}
