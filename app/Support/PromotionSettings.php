<?php

namespace App\Support;

use App\Models\Setting;

/** What a promoted day costs (VAT included) and how many can be sold, editable by staff. */
class PromotionSettings
{
    private const PREFIX = 'promotion.';

    private const DEFAULTS = [
        'price' => 29,
        // Per day, category and home county: a paid position is only worth something while it is rare.
        'max_slots' => 3,
    ];

    /** @return array{price: float, max_slots: int} */
    public static function all(): array
    {
        $stored = Setting::where('key', 'like', self::PREFIX.'%')->pluck('value', 'key');

        return [
            'price' => (float) ($stored[self::PREFIX.'price'] ?? self::DEFAULTS['price']),
            'max_slots' => (int) ($stored[self::PREFIX.'max_slots'] ?? self::DEFAULTS['max_slots']),
        ];
    }

    public static function save(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $field => $value) {
            Setting::updateOrCreate(['key' => self::PREFIX.$field], ['value' => $value]);
        }
    }
}
