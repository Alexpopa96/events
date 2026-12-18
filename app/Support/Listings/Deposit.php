<?php

namespace App\Support\Listings;

use Illuminate\Validation\Rule;

/** The advance payment a provider asks for when a client books the service. */
class Deposit
{
    public const TYPES = ['none', 'percent', 'fixed'];

    /** @return array<string, array<int, mixed>> */
    public static function rules(?string $type, bool $required): array
    {
        return [
            'deposit_type' => [Rule::requiredIf($required), 'nullable', Rule::in(self::TYPES)],
            'deposit_value' => [
                Rule::requiredIf(in_array($type, ['percent', 'fixed'], true)),
                'nullable', 'numeric', 'min:1',
                $type === 'percent' ? 'max:100' : 'max:9999999',
            ],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'deposit_type.required' => 'Spune dacă ceri avans la rezervare.',
            'deposit_value.required' => 'Completează valoarea avansului.',
            'deposit_value.min' => 'Avansul trebuie să fie de cel puțin :min.',
            'deposit_value.max' => 'Avansul poate fi de cel mult :max.',
        ];
    }

    /** The advance in lei for a price; null while the provider has not said whether they ask for one. */
    public static function amount(?string $type, ?float $value, int $price): ?int
    {
        return match ($type) {
            'none' => 0,
            'percent' => (int) round($price * $value / 100),
            'fixed' => min((int) round($value), $price),
            default => null,
        };
    }

    /** Drops a value left over from another choice. */
    public static function apply(array $data): array
    {
        if (array_key_exists('deposit_type', $data) && ! in_array($data['deposit_type'], ['percent', 'fixed'], true)) {
            $data['deposit_value'] = null;
        }

        return $data;
    }
}
