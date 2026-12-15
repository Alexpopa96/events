<?php

namespace App\Support;

use App\Models\EventType;

/** Read access to the event types nomenclature (the `event_types` table). */
class EventTypes
{
    /** The catch-all type: always available and listed last. */
    public const OTHER = 'altul';

    /**
     * How each event type reads inside a sentence or a search phrase
     * ("Fotograf nuntă", "DJ pentru petrecere privată"). Only these get
     * /<event>/<category> landing pages: types added later have no wording
     * for them, and the routes must be known without querying the database.
     */
    public const TERMS = [
        'nunta' => 'nuntă',
        'botez' => 'botez',
        'aniversare' => 'aniversare',
        'corporate' => 'evenimente corporate',
        'petrecere-privata' => 'petrecere privată',
        'concert' => 'concert',
    ];

    /**
     * @return list<string>
     */
    public static function landingValues(): array
    {
        return array_keys(self::TERMS);
    }

    /** Built-in types carry code (landing pages, demo data), so they can be disabled but not deleted. */
    public static function isBuiltIn(string $value): bool
    {
        return $value === self::OTHER || isset(self::TERMS[$value]);
    }

    public static function term(string $value): string
    {
        return self::TERMS[$value] ?? mb_strtolower(self::label($value));
    }

    /** The name of any type, public or not. */
    public static function label(string $value): string
    {
        return EventType::where('value', $value)->value('label') ?? $value;
    }

    /** Every public type, value => label. */
    public static function labels(): array
    {
        return EventType::public()->orderBy('position')->orderBy('id')->pluck('label', 'value')->all();
    }

    public static function values(): array
    {
        return array_keys(self::labels());
    }

    public static function options(): array
    {
        return collect(self::labels())
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }
}
