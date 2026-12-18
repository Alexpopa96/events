<?php

namespace App\Http\Controllers\Provider\Availability;

use App\Http\Controllers\Controller;
use App\Models\AvailabilityBlock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Provider marks one or more days as busy by hand (a private event, time off, ...),
 * on the calendar of one or more of their listings.
 */
class Store extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $profile = $request->user()->providerProfile;

        $data = $request->validate([
            'listing_ids' => ['required', 'array', 'min:1'],
            'listing_ids.*' => ['integer', Rule::exists('listings', 'id')->where('provider_profile_id', $profile->id)],
            'dates' => ['required', 'array', 'min:1', 'max:60'],
            'dates.*' => ['date', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:150'],
        ]);

        foreach ($data['listing_ids'] as $listingId) {
            foreach ($data['dates'] as $date) {
                AvailabilityBlock::firstOrCreate(
                    ['listing_id' => $listingId, 'date' => $date],
                    ['provider_profile_id' => $profile->id, 'source' => AvailabilityBlock::MANUAL, 'note' => filled($data['note'] ?? null) ? trim($data['note']) : null]
                );
            }
        }

        return back()->with('success', ['message' => count($data['dates']) > 1 ? 'Zilele au fost blocate.' : 'Ziua a fost blocată.']);
    }
}
