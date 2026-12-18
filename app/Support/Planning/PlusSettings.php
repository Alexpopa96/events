<?php

namespace App\Support\Planning;

use App\Models\Setting;

/** What the "Eveniment Plus" package costs (VAT included), editable by staff. */
class PlusSettings
{
    private const PREFIX = 'plus.';

    private const DEFAULTS = ['price' => 149];

    /** @return array{price: float} */
    public static function all(): array
    {
        $stored = Setting::where('key', 'like', self::PREFIX.'%')->pluck('value', 'key');

        return ['price' => (float) ($stored[self::PREFIX.'price'] ?? self::DEFAULTS['price'])];
    }

    public static function save(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $field => $value) {
            Setting::updateOrCreate(['key' => self::PREFIX.$field], ['value' => $value]);
        }
    }
}
