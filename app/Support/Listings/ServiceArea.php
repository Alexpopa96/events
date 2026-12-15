<?php

namespace App\Support\Listings;

use App\Models\ProviderProfile;
use Illuminate\Validation\ValidationException;

/**
 * Where a listing is offered besides its home county: extra counties, or the whole country.
 * What a provider may pick is capped by the plan (subscription_plans.max_service_counties,
 * the home county included, null for no limit).
 */
class ServiceArea
{
    public static function rules(): array
    {
        return [
            'service_county_ids' => ['nullable', 'array'],
            'service_county_ids.*' => ['integer', 'distinct', 'exists:counties,id'],
            'serves_nationwide' => ['boolean'],
        ];
    }

    /** What the plan allows, in the shape the forms read. */
    public static function limits(ProviderProfile $profile): array
    {
        $plan = $profile->activePlan();

        return ['max' => $plan?->max_service_counties, 'plan_name' => $plan?->name];
    }

    /**
     * Takes the service area out of validated listing data and checks it against the plan.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: array<int, int>} The data without the extra counties, and their ids.
     */
    public static function extract(array $data, ProviderProfile $profile): array
    {
        ['max' => $max, 'plan_name' => $planName] = self::limits($profile);

        $home = $data['county_id'] ?? null;
        $nationwide = (bool) ($data['serves_nationwide'] ?? false);

        // The home county is the base, never an "extra".
        $extra = collect($data['service_county_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->reject(fn (int $id) => $id === (int) $home)
            ->unique()
            ->values();

        unset($data['service_county_ids']);

        if ($nationwide) {
            if ($max !== null) {
                throw ValidationException::withMessages([
                    'serves_nationwide' => "Planul „{$planName}” nu include „Toată țara”. Alege județele sau treci la un plan superior.",
                ]);
            }

            // Everywhere already covers the extra counties.
            $data['serves_nationwide'] = true;

            return [$data, []];
        }

        $data['serves_nationwide'] = false;

        if ($max !== null && $extra->count() + ($home ? 1 : 0) > $max) {
            throw ValidationException::withMessages([
                'service_county_ids' => $max === 1
                    ? "Planul „{$planName}” include doar județul de bază. Treci la un plan superior ca să apari și în alte județe."
                    : "Planul „{$planName}” permite {$max} județe, inclusiv cel de bază. Treci la un plan superior pentru mai multe.",
            ]);
        }

        return [$data, $extra->all()];
    }
}
