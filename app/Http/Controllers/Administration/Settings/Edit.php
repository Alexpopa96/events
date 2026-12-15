<?php

namespace App\Http\Controllers\Administration\Settings;

use App\Http\Controllers\Controller;
use App\Support\InvoiceSettings;
use Inertia\Inertia;
use Inertia\Response;

class Edit extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Administration/Settings/Edit', [
            'invoice' => InvoiceSettings::all(),
        ]);
    }
}
