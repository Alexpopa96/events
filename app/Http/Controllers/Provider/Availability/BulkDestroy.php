<?php

namespace App\Http\Controllers\Provider\Availability;

use App\Http\Controllers\Controller;
use App\Models\AvailabilityBlock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Frees several manually blocked days at once. Days held by an accepted offer are
 * never touched here; those are released one by one, after a confirmation.
 */
class BulkDestroy extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
        ]);

        $deleted = AvailabilityBlock::query()
            ->where('provider_profile_id', $request->user()->providerProfile->id)
            ->where('source', AvailabilityBlock::MANUAL)
            ->whereIn('id', $data['ids'])
            ->delete();

        return back()->with('success', ['message' => $deleted === 1 ? 'Ziua a fost deblocată.' : 'Zilele au fost deblocate.']);
    }
}
