<?php

namespace App\Http\Controllers\Administration\Listings;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Listing;
use App\Notifications\ListingApproved;
use Illuminate\Http\RedirectResponse;

class Approve extends Controller
{
    public function __invoke(Listing $listing): RedirectResponse
    {
        abort_unless(in_array($listing->status, ['pending_review', 'rejected'], true), 409, 'Anunțul nu așteaptă aprobare.');

        if ($listing->providerProfile->status !== 'active') {
            return back()->with('error', ['message' => 'Furnizorul nu este activ. Aprobă sau reactivează întâi furnizorul.']);
        }

        if ($listing->category->approval_status === Category::REJECTED) {
            return back()->with('error', ['message' => "Categoria „{$listing->category->name}” a fost respinsă. Furnizorul trebuie să aleagă alta."]);
        }

        // Approving the listing also accepts what the provider proposed along with it.
        if ($listing->category->approval_status === Category::PENDING) {
            $listing->category->approve();
        }

        $listing->pendingEventTypes()->each->approve();

        $listing->update([
            'status' => 'published',
            'published_at' => now(),
            'rejection_reason' => null,
        ]);

        $listing->providerProfile->user->notify(new ListingApproved($listing));

        return back()->with('success', ['message' => 'Anunțul a fost publicat.']);
    }
}
