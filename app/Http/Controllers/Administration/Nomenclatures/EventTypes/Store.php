<?php

namespace App\Http\Controllers\Administration\Nomenclatures\EventTypes;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Support\Nomenclatures\EventTypeForm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Store extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = EventTypeForm::validate($request);
        $value = EventType::findByName($data['label'])?->value ?? Str::slug($data['label']);

        // A renamed type keeps its value, which may be the slug of the new name.
        for ($base = $value, $i = 2; EventType::where('value', $value)->where('approval_status', '!=', EventType::REJECTED)->exists(); $i++) {
            $value = "{$base}-{$i}";
        }

        EventType::updateOrCreate(['value' => $value], [...$data, 'approval_status' => EventType::APPROVED]);

        return back()->with('success', ['message' => 'Tipul de eveniment a fost adăugat.']);
    }
}
