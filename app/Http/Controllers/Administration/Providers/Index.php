<?php

namespace App\Http\Controllers\Administration\Providers;

use App\Http\Controllers\Controller;
use App\Models\County;
use App\Models\ProviderProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    private const SORTS = ['newest', 'oldest', 'name', 'listings'];

    public function __invoke(Request $request): Response
    {
        $status = $request->string('status', 'all')->toString();
        $search = $request->string('search')->toString();
        $county = $request->integer('county') ?: null;
        $sort = $request->string('sort')->toString();
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'newest';

        // Search and county apply to the list and to the counts on the status tabs.
        $filtered = fn (): Builder => ProviderProfile::query()
            ->when($county, fn ($query) => $query->where('county_id', $county))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('company_name', 'like', "%{$search}%")
                        ->orWhere('cui', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            });

        $providers = $filtered()
            ->with(['user:id,name,email', 'county:id,name', 'locality:id,name', 'currentSubscription.plan:id,name'])
            ->withCount('listings')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($sort === 'newest', fn ($query) => $query->latest())
            ->when($sort === 'oldest', fn ($query) => $query->oldest())
            ->when($sort === 'name', fn ($query) => $query->orderBy('company_name'))
            ->when($sort === 'listings', fn ($query) => $query->orderByDesc('listings_count'))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (ProviderProfile $provider) => [
                'id' => $provider->id,
                'company_name' => $provider->company_name,
                'cui' => $provider->cui,
                'status' => $provider->status,
                'slug' => $provider->slug,
                'logo_url' => $provider->logoUrl(),
                'is_verified' => $provider->isAnafVerified(),
                'plan_name' => $provider->currentSubscription?->plan?->name,
                'listings_count' => $provider->listings_count,
                'user' => $provider->user?->only(['name', 'email']),
                'county' => $provider->county?->only(['name']),
                'locality' => $provider->locality?->only(['name']),
                'created_at' => $provider->created_at->format('d.m.Y H:i'),
            ]);

        return Inertia::render('Administration/Providers/Index', [
            'providers' => $providers,
            'filters' => ['status' => $status, 'search' => $search, 'county' => $county, 'sort' => $sort],
            'counts' => $this->counts($filtered()),
            'totals' => [
                ...$this->counts(ProviderProfile::query()),
                'new_this_month' => ProviderProfile::where('created_at', '>=', now()->startOfMonth())->count(),
            ],
            'counties' => County::whereIn('id', ProviderProfile::select('county_id'))->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** @return array<string, int> */
    private function counts(Builder $query): array
    {
        $counts = $query->selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');

        return [
            'all' => (int) $counts->sum(),
            'pending' => (int) $counts->get('pending', 0),
            'active' => (int) $counts->get('active', 0),
            'rejected' => (int) $counts->get('rejected', 0),
            'suspended' => (int) $counts->get('suspended', 0),
        ];
    }
}
