<?php

namespace App\Http\Controllers\SavedSearches;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\County;
use App\Models\SavedSearch;
use App\Support\EventTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    public function __invoke(Request $request): Response
    {
        $searches = $request->user()->savedSearches()->latest()->get();
        $categories = Category::pluck('name', 'slug');
        $counties = County::pluck('name', 'id');

        return Inertia::render('SavedSearches/Index', [
            'savedSearches' => $searches->map(function (SavedSearch $search) use ($categories, $counties) {
                $chips = $this->chips($search->filters, $categories, $counties);

                return [
                    'id' => $search->id,
                    'name' => $search->name,
                    'chips' => $chips,
                    'summary' => $chips ? implode(' · ', array_column($chips, 'label')) : 'Toate anunțurile',
                    'category_slug' => $search->filters['categories'][0] ?? null,
                    'query' => $search->queryParams(),
                    'created_at' => $search->created_at->diffForHumans(),
                ];
            }),
        ]);
    }

    /**
     * What the search filters for, one readable tag each, so the list doesn't
     * need to show raw filter keys.
     *
     * @return list<array{kind: string, label: string}>
     */
    private function chips(array $filters, Collection $categories, Collection $counties): array
    {
        $chips = [];
        $add = function (string $kind, string $label) use (&$chips) {
            $chips[] = ['kind' => $kind, 'label' => $label];
        };
        $lei = fn ($value) => number_format((float) $value, 0, ',', '.');

        if (! empty($filters['q'])) {
            $add('q', '"'.$filters['q'].'"');
        }

        foreach ($filters['categories'] ?? [] as $slug) {
            $add('category', $categories[$slug] ?? $slug);
        }

        foreach ($filters['event_types'] ?? [] as $type) {
            $add('event', EventTypes::label($type));
        }

        foreach ($filters['county_ids'] ?? [] as $id) {
            if (isset($counties[$id])) {
                $add('county', $counties[$id]);
            }
        }

        if (! empty($filters['price_min']) && ! empty($filters['price_max'])) {
            $add('price', $lei($filters['price_min']).' – '.$lei($filters['price_max']).' lei');
        } elseif (! empty($filters['price_max'])) {
            $add('price', 'sub '.$lei($filters['price_max']).' lei');
        } elseif (! empty($filters['price_min'])) {
            $add('price', 'de la '.$lei($filters['price_min']).' lei');
        }

        if (! empty($filters['rating'])) {
            $add('rating', $filters['rating'].'+ stele');
        }

        if (! empty($filters['featured'])) {
            $add('featured', 'doar premium');
        }

        return $chips;
    }
}
