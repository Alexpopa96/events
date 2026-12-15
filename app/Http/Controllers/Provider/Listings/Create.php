<?php

namespace App\Http\Controllers\Provider\Listings;

use App\Http\Controllers\Controller;
use App\Models\County;
use App\Support\Listings\CategoryChoice;
use App\Support\Listings\EventTypeChoice;
use App\Support\Listings\ServiceArea;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Create extends Controller
{
    public function __invoke(Request $request): Response
    {
        $profile = $request->user()->providerProfile;
        $plan = $profile->activePlan();
        $activeListings = $profile->listings()->where('status', '!=', 'archived')->count();

        return Inertia::render('Provider/Listings/Create', [
            'categories' => CategoryChoice::options($profile),
            'eventTypes' => EventTypeChoice::options($profile),
            'counties' => County::orderBy('name')->get(['id', 'name']),
            'serviceArea' => ServiceArea::limits($profile),
            'quota' => [
                'used' => $activeListings,
                'max' => $plan?->max_listings,
                'plan_name' => $plan?->name,
                'max_photos' => $plan?->max_photos_per_listing,
            ],
        ]);
    }
}
