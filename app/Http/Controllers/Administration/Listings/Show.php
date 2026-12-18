<?php

namespace App\Http\Controllers\Administration\Listings;

use App\Http\Controllers\Controller;
use App\Models\EventType;
use App\Models\Listing;
use App\Support\EventTypes;
use App\Support\RichText;
use Inertia\Inertia;
use Inertia\Response;

class Show extends Controller
{
    public function __invoke(Listing $listing): Response
    {
        abort_if(in_array($listing->status, ['draft', 'archived'], true), 404);

        $listing->load(['category:id,name,approval_status', 'county:id,name', 'locality:id,name', 'media', 'providerProfile.user:id,name,email']);

        $provider = $listing->providerProfile;
        $eventTypeLabels = EventTypes::labels();

        return Inertia::render('Administration/Listings/Show', [
            'listing' => [
                ...$listing->only(['id', 'title', 'slug', 'status', 'hidden_by_plan', 'rejection_reason', 'price_type', 'price_from', 'price_to', 'currency', 'deposit_type', 'deposit_value']),
                'description_html' => RichText::html($listing->description),
                'category' => $listing->category?->name,
                'category_status' => $listing->category?->approval_status,
                'pending_event_types' => $listing->pendingEventTypes()->pluck('label'),
                'county' => $listing->county?->name,
                'locality' => $listing->locality?->name,
                'benefits' => $listing->benefits ?? [],
                'availability_note' => $listing->shows_availability ? $listing->availability_note : null,
                'event_types' => collect($listing->event_types ?? [])->map(fn ($type) => $eventTypeLabels[$type] ?? (EventType::where('value', $type)->value('label') ?? $type).' (neaprobat)')->values(),
                'created_at' => $listing->created_at->format('d.m.Y H:i'),
                'updated_at' => $listing->updated_at->format('d.m.Y H:i'),
                'published_at' => $listing->published_at?->format('d.m.Y H:i'),
                'media' => $listing->media->map(fn ($media) => [
                    'id' => $media->id,
                    'type' => $media->type,
                    'url' => "/storage/{$media->path}",
                    'is_cover' => $media->is_cover,
                ]),
                'provider' => [
                    'id' => $provider->id,
                    'company_name' => $provider->company_name,
                    'status' => $provider->status,
                    'email' => $provider->user?->email,
                ],
            ],
        ]);
    }
}
