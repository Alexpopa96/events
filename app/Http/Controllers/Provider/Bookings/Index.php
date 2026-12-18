<?php

namespace App\Http\Controllers\Provider\Bookings;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The events a provider has booked (accepted offers), with what was collected and what is still due. */
class Index extends Controller
{
    public function __invoke(Request $request): Response
    {
        $period = $request->string('period')->toString() === 'past' ? 'past' : 'upcoming';

        $bookings = Offer::query()
            ->where('provider_profile_id', $request->user()->providerProfile->id)
            ->where('status', Offer::ACCEPTED)
            ->with(['quoteRequest.category:id,name', 'listing:id,title'])
            ->get()
            ->map(function (Offer $offer) {
                $lead = $offer->quoteRequest;
                $date = $offer->event_date ?? $lead->event_date;
                $deposit = $offer->depositAmount();
                $paid = $offer->deposit_paid_at !== null;

                return [
                    'id' => $offer->id,
                    'lead_id' => $lead->id,
                    'date' => $date?->toDateString(),
                    'title' => $lead->title ?: $lead->category->name,
                    'listing' => $offer->listing?->title,
                    'location' => $offer->location ?? $lead->city,
                    'guest_count' => $offer->guest_count ?? $lead->guest_count,
                    'client' => ['name' => $lead->name, 'phone' => $lead->phone, 'email' => $lead->email],
                    'price' => $offer->price,
                    'deposit' => $deposit,
                    'deposit_paid_at' => $offer->deposit_paid_at?->format('d.m.Y'),
                    'remaining' => $offer->price - ($paid ? (int) $deposit : 0),
                ];
            });

        // A booking without a date has not happened yet.
        [$past, $upcoming] = $bookings->partition(fn (array $booking) => $booking['date'] && $booking['date'] < today()->toDateString());

        return Inertia::render('Provider/Bookings/Index', [
            'period' => $period,
            'bookings' => ($period === 'past'
                ? $past->sortByDesc('date')
                : $upcoming->sortBy(fn (array $booking) => $booking['date'] ?? '9999'))->values(),
            'counts' => ['upcoming' => $upcoming->count(), 'past' => $past->count()],
            'totals' => [
                'value' => (int) $upcoming->sum('price'),
                'collected' => (int) $upcoming->whereNotNull('deposit_paid_at')->sum('deposit'),
                'due' => (int) $upcoming->whereNull('deposit_paid_at')->sum('deposit'),
            ],
        ]);
    }
}
