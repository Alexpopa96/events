<?php

namespace App\Http\Controllers\Administration\Settings;

use App\Http\Controllers\Controller;
use App\Support\InvoiceSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class Update extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'cui' => ['nullable', 'string', 'max:20'],
            'reg_com' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bank' => ['nullable', 'string', 'max:80'],
            'iban' => ['nullable', 'string', 'max:40'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:99'],
            'series' => ['required', 'string', 'alpha_num', 'max:10'],
            'footer_note' => ['nullable', 'string', 'max:200'],
        ], [
            'required' => 'Câmpul este obligatoriu.',
            'email' => 'Introdu o adresă de email validă.',
            'numeric' => 'Introdu un număr.',
            'alpha_num' => 'Doar litere și cifre.',
            'min' => 'Valoarea este prea mică.',
            'max' => 'Valoarea este prea mare.',
        ]);

        InvoiceSettings::save($data);

        return back()->with('success', ['message' => 'Setările au fost salvate.']);
    }
}
