<?php

namespace App\Http\Controllers\Administration\Invoices;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class Show extends Controller
{
    public function __invoke(Invoice $invoice): View|RedirectResponse
    {
        if ($invoice->pdf_url) {
            return redirect()->away($invoice->pdf_url);
        }

        $invoice->load(['providerProfile.county', 'providerProfile.locality']);

        return view('invoices.show', ['invoice' => $invoice]);
    }
}
