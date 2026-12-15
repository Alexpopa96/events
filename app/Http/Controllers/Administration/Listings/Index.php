<?php

namespace App\Http\Controllers\Administration\Listings;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    /** Drafts and archived listings are the provider's own business, so they never show up here. */
    private const STATUSES = ['pending_review', 'published', 'rejected'];

    public function __invoke(Request $request): Response
    {
        $status = $request->string('status', 'pending_review')->toString();
        $search = $request->string('search')->toString();

        $listings = Listing::query()
            ->with(['category:id,name', 'providerProfile:id,company_name', 'county:id,name', 'locality:id,name', 'media'])
            ->whereIn('status', in_array($status, self::STATUSES, true) ? [$status] : self::STATUSES)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhereHas('providerProfile', fn ($profile) => $profile->where('company_name', 'like', "%{$search}%"));
                });
            })
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Listing $listing) => [
                'id' => $listing->id,
                'title' => $listing->title,
                'category' => $listing->category?->name,
                'provider' => $listing->providerProfile->company_name,
                'county' => $listing->county?->name,
                'locality' => $listing->locality?->name,
                'status' => $listing->status,
                'price_type' => $listing->price_type,
                'price_from' => $listing->price_from,
                'cover_url' => $this->coverUrl($listing),
                'media_count' => $listing->media->count(),
                'updated_at' => $listing->updated_at->format('d.m.Y H:i'),
            ]);

        $counts = Listing::query()
            ->whereIn('status', self::STATUSES)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return Inertia::render('Administration/Listings/Index', [
            'listings' => $listings,
            'filters' => ['status' => $status, 'search' => $search],
            'counts' => [
                'all' => $counts->sum(),
                'pending_review' => $counts->get('pending_review', 0),
                'published' => $counts->get('published', 0),
                'rejected' => $counts->get('rejected', 0),
            ],
        ]);
    }

    private function coverUrl(Listing $listing): ?string
    {
        $photos = $listing->media->where('type', 'photo');
        $cover = $photos->firstWhere('is_cover', true) ?? $photos->first();

        return $cover ? "/storage/{$cover->path}" : null;
    }
}
