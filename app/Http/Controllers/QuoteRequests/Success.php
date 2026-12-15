<?php

namespace App\Http\Controllers\QuoteRequests;

use App\Support\RichText;
use App\Http\Controllers\Controller;
use App\Models\QuoteRequest;
use App\Support\EventTypes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class Success extends Controller
{
    public function __invoke(Request $request, QuoteRequest $quoteRequest): Response|RedirectResponse
    {
        abort_unless($quoteRequest->user_id === $request->user()->id, 403);

        // The page is flashed once after submitting, but stays reachable for an hour so a
        // refresh (or coming back from the browser history) doesn't bounce the client away.
        $justSubmitted = (int) $request->session()->get('quote_request_success_id') === $quoteRequest->id;

        if (! $justSubmitted && $quoteRequest->created_at->lt(now()->subHour())) {
            return redirect()->route('quote-requests.show', $quoteRequest);
        }

        $quoteRequest->load('category:id,name');

        $siblings = $quoteRequest->group_token
            ? $quoteRequest->siblings()->with('category:id,name')->get(['id', 'category_id', 'status', 'budget_range'])
            : collect();

        return Inertia::render('QuoteRequests/Success', [
            'quoteRequest' => [
                'id' => $quoteRequest->id,
                'title' => $quoteRequest->title,
                'category' => $quoteRequest->category->name,
                'event_type_label' => $quoteRequest->event_type ? EventTypes::label($quoteRequest->event_type) : null,
                'event_date' => optional($quoteRequest->event_date)->format('d.m.Y'),
                'city' => $quoteRequest->city,
                'county' => $quoteRequest->county,
                'guest_count' => $quoteRequest->guest_count,
                'budget_range' => $quoteRequest->budget_range,
                'preferences' => $quoteRequest->preferences,
                'message' => RichText::html($quoteRequest->message),
                'name' => $quoteRequest->name,
                'email' => $quoteRequest->email,
                'phone' => $quoteRequest->phone,
                'notes' => $quoteRequest->notes,
                'platform_only' => (bool) $quoteRequest->platform_only,
                'contact_method' => $quoteRequest->contact_method,
                'status' => $quoteRequest->status,
                'rejection_reason' => $quoteRequest->rejection_reason,
                'created_at' => $quoteRequest->created_at->format('d.m.Y, H:i'),
            ],
            // The other categories submitted in the same package, so the success
            // page can say "and 2 more" instead of only confirming this one.
            'package' => $siblings->map(fn (QuoteRequest $sibling) => [
                'id' => $sibling->id,
                'category' => $sibling->category->name,
                'budget_range' => $sibling->budget_range,
            ])->values(),
        ]);
    }
}
