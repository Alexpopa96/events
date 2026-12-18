<?php

namespace App\Http\Controllers\Provider\Listings;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use App\Notifications\NewListingPendingApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\Listings\CategoryChoice;
use App\Support\Listings\Deposit;
use App\Support\Listings\EventTypeChoice;
use App\Support\Listings\ServiceArea;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Update extends Controller
{
    public function __invoke(Request $request, Listing $listing): RedirectResponse
    {
        abort_unless($listing->provider_profile_id === $request->user()->providerProfile?->id, 403);

        // A listing under review or online needs its place, or it drops out of every county page.
        $submit = $request->input('action') === 'submit';
        $live = in_array($listing->status, ['pending_review', 'published'], true);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            ...CategoryChoice::rules($request->user()->providerProfile, $listing->category_id),
            'description' => ['nullable', 'string'],
            'price_type' => ['required', Rule::in(['fixed', 'starting_from', 'per_hour', 'on_request'])],
            'price_from' => ['nullable', 'numeric', 'min:0'],
            'price_to' => ['nullable', 'numeric', 'min:0', 'gte:price_from'],
            ...Deposit::rules($request->input('deposit_type'), $submit),
            'benefits' => ['nullable', 'array'],
            'benefits.*' => ['string', 'max:120'],
            ...EventTypeChoice::rules($request->user()->providerProfile, $listing->event_types ?? []),
            'county_id' => [Rule::requiredIf($submit || $live), 'nullable', 'integer', 'exists:counties,id'],
            'locality_id' => [Rule::requiredIf($submit), 'nullable', 'integer', Rule::exists('localities', 'id')->where('county_id', $request->input('county_id'))],
            ...ServiceArea::rules(),
            'shows_availability' => ['boolean'],
            'availability_note' => ['nullable', 'string', 'max:300'],
            'action' => ['required', Rule::in(['save', 'submit', 'unpublish'])],
        ], [
            ...Deposit::messages(),
            'county_id.required' => 'Alege județul în care oferi serviciul.',
            'locality_id.required' => 'Alege localitatea înainte să trimiți anunțul spre verificare.',
        ]);

        $action = $data['action'];
        unset($data['action']);

        if ($action === 'submit' && ! in_array($listing->status, ['pending_review', 'published'], true)) {
            $profile = $request->user()->providerProfile;
            $plan = $profile->activePlan();
            $live = $profile->listings()->whereIn('status', ['pending_review', 'published'])->count();

            if ($plan?->max_listings !== null && $live >= $plan->max_listings) {
                return back()->with('error', [
                    'message' => "Planul \"{$plan->name}\" permite {$plan->max_listings} ".($plan->max_listings > 1 ? 'anunțuri active' : 'anunț activ').'. Retrage un anunț la ciornă sau treci la un plan superior.',
                ]);
            }
        }

        $data = Deposit::apply($data);
        $data = CategoryChoice::apply($data, $request->user()->providerProfile);
        $data = EventTypeChoice::apply($data, $request->user()->providerProfile);
        [$data, $extraCounties] = ServiceArea::extract($data, $request->user()->providerProfile);

        if ($action === 'submit' && Category::whereKey($data['category_id'])->value('approval_status') === Category::REJECTED) {
            throw ValidationException::withMessages(['category_id' => 'Categoria propusă a fost respinsă. Alege alta.']);
        }

        $data['benefits'] = collect($data['benefits'] ?? [])
            ->map(fn ($benefit) => trim($benefit))
            ->filter()
            ->values()
            ->all();

        if (! empty($data['description'])) {
            $data['description'] = clean($data['description'], 'listing_description');
        }

        $message = 'Anunțul a fost salvat.';

        if ($action === 'submit') {
            $data['status'] = 'pending_review';
            $data['rejection_reason'] = null;
            $message = 'Anunțul a fost trimis spre verificare.';
        } elseif ($action === 'unpublish') {
            $data['status'] = 'draft';
            $data['published_at'] = null;
            $message = 'Anunțul a fost retras și mutat la ciorne.';
        }

        $entersQueue = $action === 'submit' && $listing->status !== 'pending_review';

        $listing->update($data);
        $listing->servedCounties()->sync($extraCounties);

        if ($entersQueue) {
            User::role('admin')->get()->each->notify(new NewListingPendingApproval($listing));
        }

        return redirect()
            ->route('provider.listings.edit', $listing)
            ->with('success', ['message' => $message]);
    }
}
