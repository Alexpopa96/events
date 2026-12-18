<?php

namespace App\Http\Controllers\Administration\Settings;

use App\Http\Controllers\Controller;
use App\Support\InvoiceSettings;
use App\Support\Planning\PlusSettings;
use App\Support\PromotionSettings;
use Inertia\Inertia;
use Inertia\Response;

class Edit extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Administration/Settings/Edit', [
            'invoice' => InvoiceSettings::all(),
            'promotion' => PromotionSettings::all(),
            'plus' => PlusSettings::all(),
        ]);
    }
}
