<?php

namespace App\Support\Invitations;

/**
 * The programmed themes. Each has a matching look in Components/Invitations/Card.vue; a design made
 * by staff is a theme with its own colours, font and ornament image.
 */
class Themes
{
    public const ALL = [
        'floral' => ['label' => 'Floral', 'font' => 'Great Vibes', 'colors' => ['background' => '#FFF7F4', 'ink' => '#4A2C3A', 'accent' => '#C4607A']],
        'eleganta' => ['label' => 'Eleganță', 'font' => 'Playfair Display', 'colors' => ['background' => '#14141C', 'ink' => '#F4EBD9', 'accent' => '#D4AF6A']],
        'minimal' => ['label' => 'Minimal', 'font' => 'Cormorant Garamond', 'colors' => ['background' => '#FAFAF7', 'ink' => '#1F2421', 'accent' => '#6B7F6E']],
        'botez' => ['label' => 'Norișori', 'font' => 'Dancing Script', 'colors' => ['background' => '#EEF6FC', 'ink' => '#2B4461', 'accent' => '#5D9BD0']],
        'petrecere' => ['label' => 'Confetti', 'font' => 'Outfit', 'colors' => ['background' => '#2A0F4F', 'ink' => '#FFFFFF', 'accent' => '#FFC94A']],
    ];

    public const FONTS = ['Great Vibes', 'Dancing Script', 'Playfair Display', 'Cormorant Garamond', 'Outfit'];

    public static function options(): array
    {
        return collect(self::ALL)->map(fn (array $theme, string $value) => ['value' => $value] + $theme)->values()->all();
    }
}
