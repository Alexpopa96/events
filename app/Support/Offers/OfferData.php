<?php

namespace App\Support\Offers;

use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\QuoteRequest;
use App\Support\Listings\Deposit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validation and shaping of the fields a provider fills in when making or editing an offer.
 */
class OfferData
{
    /**
     * @return array<string, mixed>
     */
    public static function validate(Request $request, QuoteRequest $lead, ProviderProfile $profile): array
    {
        $rules = [
            // The offer hangs off one of the provider's published listings in the requested category.
            'listing_id' => ['required', 'integer', Rule::exists('listings', 'id')
                ->where('provider_profile_id', $profile->id)
                ->where('status', 'published')
                ->where('hidden_by_plan', 0)
                ->where('category_id', $lead->category_id)],
            // With price lines the total is computed from them; without, it is typed in.
            'price' => ['required_without:items', 'nullable', 'integer', 'min:1', 'max:10000000'],
            'items' => ['nullable', 'array', 'max:20'],
            'items.*.name' => ['required', 'string', 'max:120'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:10000000'],
            ...Deposit::rules($request->input('deposit_type'), false),
            'event_date' => ['nullable', 'date', 'after_or_equal:today'],
            'guest_count' => ['nullable', 'string', 'max:50'],
            'location' => ['nullable', 'string', 'max:150'],
            'valid_until' => ['required', 'date', 'after_or_equal:today'],
            'includes' => ['nullable', 'array', 'max:10'],
            'includes.*' => ['string', 'max:100'],
            'message' => ['nullable', 'string', 'max:1500'],
        ];

        // A quote that outlives the event it is for makes no sense.
        $proposed = $request->input('event_date');
        $eventDate = is_string($proposed) && strtotime($proposed) ? Carbon::parse($proposed) : $lead->event_date;

        if ($eventDate && $eventDate->gte(today())) {
            $rules['valid_until'][] = 'before_or_equal:'.$eventDate->toDateString();
        }

        $data = $request->validate($rules, [
            ...Deposit::messages(),
            'listing_id.required' => 'Alege anunțul pe care se bazează oferta.',
            'listing_id.exists' => 'Alege unul dintre anunțurile tale publicate din această categorie.',
            'valid_until.before_or_equal' => 'Oferta nu poate fi valabilă după data evenimentului.',
            'price.required_without' => 'Adaugă un preț sau cel puțin o linie în propunere.',
            'items.*.name.required' => 'Scrie ce reprezintă linia.',
            'items.*.qty.*' => 'Cantitatea trebuie să fie cel puțin 1.',
            'items.*.unit_price.*' => 'Completează prețul liniei.',
        ]);

        $data['includes'] = collect($data['includes'] ?? [])
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        $data['message'] = filled($data['message'] ?? null) ? trim($data['message']) : null;

        $data['items'] = collect($data['items'] ?? [])
            ->map(fn (array $item) => ['name' => trim($item['name']), 'qty' => (int) $item['qty'], 'unit_price' => (int) $item['unit_price']])
            ->values()
            ->all() ?: null;

        if ($data['items']) {
            $data['price'] = collect($data['items'])->sum(fn (array $item) => $item['qty'] * $item['unit_price']);

            if ($data['price'] < 1 || $data['price'] > 10000000) {
                throw ValidationException::withMessages(['price' => 'Totalul trebuie să fie între 1 și 10.000.000 lei.']);
            }
        }

        // Not sent at all: the advance written on the listing applies.
        if (! $request->has('deposit_type')) {
            $listing = $profile->listings()->find($data['listing_id']);
            $data['deposit_type'] = $listing->deposit_type;
            $data['deposit_value'] = $listing->deposit_value;
        }

        $data = Deposit::apply([...$data, 'deposit_type' => $data['deposit_type'] ?? null]);

        if ($data['deposit_type'] === 'fixed' && $data['deposit_value'] > $data['price']) {
            throw ValidationException::withMessages(['deposit_value' => 'Avansul nu poate depăși prețul ofertei.']);
        }

        foreach (['event_date', 'guest_count', 'location'] as $field) {
            $data[$field] = filled($data[$field] ?? null) ? $data[$field] : null;
        }

        return $data;
    }

    /**
     * Published listings the provider can base an offer on for this request.
     *
     * @return Collection<int, Listing>
     */
    public static function listingsFor(ProviderProfile $profile, QuoteRequest $lead)
    {
        return $profile->listings()
            ->publiclyVisible()
            ->where('category_id', $lead->category_id)
            ->get(['id', 'title', 'deposit_type', 'deposit_value']);
    }
}
