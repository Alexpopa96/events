<?php

namespace App\Http\Controllers\Provider\Availability;

use App\Http\Controllers\Controller;
use App\Models\AvailabilityBlock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Frees several manually blocked days at once. Days held by an accepted offer are
 * never touched here; those are released one by one, after a confirmation.
 * With `all_listings`, the same days are freed on every listing's calendar.
 */
class BulkDestroy extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'all_listings' => ['boolean'],
        ]);

        $manual = fn () => AvailabilityBlock::query()
            ->where('provider_profile_id', $request->user()->providerProfile->id)
            ->where('source', AvailabilityBlock::MANUAL);

        $dates = $manual()->whereIn('id', $data['ids'])->get()->map(fn (AvailabilityBlock $block) => $block->date->toDateString())->unique();

        $request->boolean('all_listings')
            ? $manual()->where(fn ($query) => $dates->each(fn (string $date) => $query->orWhereDate('date', $date)))
                ->when($dates->isEmpty(), fn ($query) => $query->whereRaw('1 = 0'))
                ->delete()
            : $manual()->whereIn('id', $data['ids'])->delete();

        return back()->with('success', ['message' => $dates->count() === 1 ? 'Ziua a fost deblocată.' : 'Zilele au fost deblocate.']);
    }
}
