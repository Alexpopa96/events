<?php

namespace App\Http\Controllers\Provider\Listings;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The provider picks a hidden listing as one the plan keeps visible; another one gives up its place.
 */
class Activate extends Controller
{
    public function __invoke(Request $request, Listing $listing): RedirectResponse
    {
        $profile = $request->user()->providerProfile;

        abort_unless($listing->provider_profile_id === $profile?->id, 403);
        abort_unless($listing->status === 'published' && $listing->hidden_by_plan, 409, 'Anunțul nu poate fi activat.');

        $visible = fn () => $profile->listings()->where('status', 'published')->where('hidden_by_plan', false)->pluck('title', 'id');
        $before = $visible();

        $listing->newQuery()->whereKey($listing->id)->toBase()->update(['plan_priority_at' => now()]);
        $profile->syncPlanVisibility();

        $nowHidden = $before->diffKeys($visible());

        return back()->with('success', ['message' => "Anunțul „{$listing->title}” este acum activ."
            .($nowHidden->isEmpty() ? '' : ' Am ascuns „'.$nowHidden->implode('”, „').'”.')]);
    }
}
