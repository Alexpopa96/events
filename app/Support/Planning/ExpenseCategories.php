<?php

namespace App\Support\Planning;

/** The groups a hand-added expense can be filed under. */
class ExpenseCategories
{
    public const LABELS = [
        'locatie' => 'Locație',
        'mancare' => 'Mâncare și băuturi',
        'foto-video' => 'Foto și video',
        'muzica' => 'Muzică',
        'decor' => 'Decor și flori',
        'tinute' => 'Ținute și beauty',
        'transport' => 'Transport',
        'invitatii' => 'Invitații și cadouri',
        'altele' => 'Altele',
    ];

    /** @return list<array{key: string, label: string}> */
    public static function options(): array
    {
        return collect(self::LABELS)->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])->values()->all();
    }

    /** @return list<string> */
    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }
}
