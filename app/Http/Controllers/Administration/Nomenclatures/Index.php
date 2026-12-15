<?php

namespace App\Http\Controllers\Administration\Nomenclatures;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\EventType;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Support\EventTypes;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Index extends Controller
{
    /** The nomenclatures, plus what providers proposed and still waits for a decision. */
    public function __invoke(Request $request): Response
    {
        $canReview = $request->user()->can('create category');

        return Inertia::render('Administration/Nomenclatures/Index', [
            'categories' => Category::where('approval_status', Category::APPROVED)
                ->withCount(['listings', 'quoteRequests', 'children'])
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map(fn (Category $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'position' => $category->position,
                    'is_active' => $category->is_active,
                    'listings_count' => $category->listings_count,
                    'quote_requests_count' => $category->quote_requests_count,
                    'can_delete' => $category->listings_count + $category->quote_requests_count + $category->children_count === 0,
                    'can_disable' => true,
                ]),
            'eventTypes' => EventType::where('approval_status', EventType::APPROVED)
                ->orderBy('position')
                ->orderBy('id')
                ->get()
                ->map(function (EventType $type) {
                    $listings = Listing::whereJsonContains('event_types', $type->value)->count();
                    $quoteRequests = QuoteRequest::where('event_type', $type->value)->count();

                    return [
                        'id' => $type->id,
                        'name' => $type->label,
                        'position' => $type->position,
                        'is_active' => $type->is_active,
                        'listings_count' => $listings,
                        'quote_requests_count' => $quoteRequests,
                        'can_delete' => ! EventTypes::isBuiltIn($type->value) && $listings + $quoteRequests === 0,
                        'can_disable' => $type->value !== EventTypes::OTHER,
                    ];
                }),
            ...($canReview ? $this->proposals() : []),
        ]);
    }

    private function proposals(): array
    {
        return [
            'categoryProposals' => Category::where('approval_status', Category::PENDING)
                ->with('proposedBy:id,company_name')
                ->withCount('listings')
                ->oldest()
                ->get()
                ->map(fn (Category $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'provider' => $category->proposedBy?->company_name,
                    'listings_count' => $category->listings_count,
                    'created_at' => $category->created_at->format('d.m.Y H:i'),
                ]),
            'eventTypeProposals' => EventType::where('approval_status', EventType::PENDING)
                ->with('proposedBy:id,company_name')
                ->oldest()
                ->get()
                ->map(fn (EventType $type) => [
                    'id' => $type->id,
                    'name' => $type->label,
                    'provider' => $type->proposedBy?->company_name,
                    'listings_count' => Listing::whereJsonContains('event_types', $type->value)->count(),
                    'created_at' => $type->created_at->format('d.m.Y H:i'),
                ]),
        ];
    }
}
