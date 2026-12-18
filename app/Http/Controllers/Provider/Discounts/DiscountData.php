<?php

namespace App\Http\Controllers\Provider\Discounts;

use App\Models\ListingDiscount;
use App\Models\ProviderProfile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Validation shared by creating and editing a discount. */
class DiscountData
{
    /** @return array{0: array<string, mixed>, 1: array<int, int>} the attributes and the listing ids */
    public static function from(Request $request, ProviderProfile $profile): array
    {
        $data = $request->validate([
            'listing_ids' => ['required', 'array', 'min:1'],
            'listing_ids.*' => ['integer', Rule::exists('listings', 'id')->where('provider_profile_id', $profile->id)],
            'type' => ['required', Rule::in([ListingDiscount::PERCENT, ListingDiscount::PRICE, ListingDiscount::BONUS])],
            'percent' => ['nullable', 'required_if:type,percent', 'integer', 'between:1,90'],
            'price' => ['nullable', 'required_if:type,price', 'numeric', 'min:1', 'max:999999'],
            'bonus' => ['nullable', 'required_if:type,bonus', 'string', 'max:80'],
            'weekdays' => ['nullable', 'array'],
            'weekdays.*' => ['integer', 'between:1,7', 'distinct'],
            'starts_on' => ['nullable', 'required_with:ends_on', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'required_with:starts_on', 'date_format:Y-m-d'],
            'repeats_yearly' => ['boolean'],
            'book_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ], [
            'listing_ids.required' => 'Alege cel puțin un serviciu.',
            'percent.required_if' => 'Completează reducerea.',
            'percent.between' => 'Reducerea trebuie să fie între 1% și 90%.',
            'price.required_if' => 'Completează prețul special.',
            'bonus.required_if' => 'Descrie bonusul.',
            'starts_on.required_with' => 'Alege și începutul perioadei.',
            'ends_on.required_with' => 'Alege și sfârșitul perioadei.',
            'book_until.after_or_equal' => 'Termenul de rezervare a trecut deja.',
        ]);

        $repeats = $request->boolean('repeats_yearly') && filled($data['starts_on'] ?? null);

        // A yearly period may run over New Year (1 Dec – 28 Feb); a one-off one may not end before it starts.
        if (! $repeats && filled($data['starts_on'] ?? null) && $data['ends_on'] < $data['starts_on']) {
            throw ValidationException::withMessages(['ends_on' => 'Sfârșitul perioadei este înaintea începutului.']);
        }

        if ($data['type'] === ListingDiscount::PRICE) {
            $cheaper = $profile->listings()->whereIn('id', $data['listing_ids'])
                ->where('price_from', '<=', $data['price'])->value('title');

            if ($cheaper !== null) {
                throw ValidationException::withMessages(['price' => "Prețul special trebuie să fie sub prețul obișnuit al anunțului „{$cheaper}”."]);
            }
        }

        $days = collect($data['weekdays'] ?? [])->map(fn ($day) => (int) $day)->sort()->values()->all();

        return [[
            'type' => $data['type'],
            'percent' => $data['type'] === ListingDiscount::PERCENT ? $data['percent'] : null,
            'price' => $data['type'] === ListingDiscount::PRICE ? $data['price'] : null,
            'bonus' => $data['type'] === ListingDiscount::BONUS ? trim($data['bonus']) : null,
            'weekdays' => $days === [] || count($days) === 7 ? null : $days,
            'starts_on' => $data['starts_on'] ?? null,
            'ends_on' => $data['ends_on'] ?? null,
            'repeats_yearly' => $repeats,
            'book_until' => $data['book_until'] ?? null,
        ], $data['listing_ids']];
    }
}
