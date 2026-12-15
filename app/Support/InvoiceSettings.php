<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Everything about the subscription invoices that staff edit under "Setări platformă":
 * the issuing company, the VAT rate included in the plan prices, the number series and the footer.
 */
class InvoiceSettings
{
    private const PREFIX = 'invoice.';

    private const DEFAULTS = [
        'name' => 'EventsHub',
        'cui' => null,
        'reg_com' => null,
        'address' => null,
        'email' => null,
        'phone' => null,
        'bank' => null,
        'iban' => null,
        'vat_rate' => 21,
        'series' => 'INV',
        'footer_note' => 'Document generat electronic de platforma EventsHub.',
    ];

    public static function all(): array
    {
        $stored = Setting::where('key', 'like', self::PREFIX.'%')->pluck('value', 'key');

        $settings = collect(self::DEFAULTS)
            ->map(fn ($default, $field) => $stored->has(self::PREFIX.$field) ? $stored[self::PREFIX.$field] : $default)
            ->all();

        $settings['vat_rate'] = (float) $settings['vat_rate'];

        return $settings;
    }

    /** Saves the given fields; unknown ones are ignored. */
    public static function save(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $field => $value) {
            Setting::updateOrCreate(['key' => self::PREFIX.$field], ['value' => $value]);
        }
    }
}
