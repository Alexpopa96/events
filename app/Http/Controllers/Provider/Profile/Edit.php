<?php

namespace App\Http\Controllers\Provider\Profile;

use App\Support\RichText;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Edit extends Controller
{
    public function __invoke(Request $request): Response
    {
        $profile = $request->user()->providerProfile;

        return Inertia::render('Provider/Profile/Edit', [
            'profile' => [
                'slug' => $profile->slug,
                'company_name' => $profile->company_name,
                'cui' => $profile->cui,
                'reg_com' => $profile->reg_com,
                'anaf_status' => $profile->anaf_status,
                'anaf_verified_at' => $profile->anaf_verified_at?->format('d.m.Y'),
                'representative' => $request->user()->name,
                'created_at' => $profile->created_at->format('d.m.Y'),
                'approved_at' => $profile->approved_at?->format('d.m.Y'),
                'description' => RichText::html($profile->description),
                // Until set on the profile, contact data comes from the account.
                'phone' => $profile->phone ?: $request->user()->phone,
                'whatsapp' => $profile->whatsapp,
                'email' => $profile->email ?: $request->user()->email,
                'website' => $profile->website,
                'address' => $profile->address,
                'county' => $profile->county?->name,
                'locality' => $profile->locality?->name,
                'social_links' => $profile->social_links ?? [],
                'logo_path' => $profile->logo_path ? "/storage/{$profile->logo_path}" : null,
                'cover_path' => $profile->cover_path ? "/storage/{$profile->cover_path}" : null,
                'status' => $profile->status,
                'completion_score' => $profile->calculateProfileCompletionScore(),
            ],
        ]);
    }
}
