<?php

namespace Database\Seeders;

use App\Models\InvitationDesign;
use App\Support\Invitations\Themes;
use Illuminate\Database\Seeder;

/** A starting catalogue; staff edit prices and looks from the panel. Running it again changes nothing. */
class InvitationDesignSeeder extends Seeder
{
    public function run(): void
    {
        $designs = [
            ['Trandafir', 'nunta', 'floral', 149, 'Flori delicate și litere caligrafice.', []],
            ['Seară de gală', 'nunta', 'eleganta', 149, 'Fundal închis cu accente aurii.', []],
            ['Frunză de salvie', 'nunta', 'minimal', 99, 'Simplu, aerisit, în nuanțe naturale.', []],
            ['Norișor', 'botez', 'botez', 129, 'Nori și stele pentru ziua botezului.', []],
            ['Bujor', 'botez', 'floral', 99, 'Roz pudrat, pentru o zi de sărbătoare.', ['background' => '#FDF0F5', 'ink' => '#5B2A45', 'accent' => '#D9719F']],
            ['Confetti', 'aniversare', 'petrecere', 49, 'Culoare și voie bună pentru aniversări.', []],
        ];

        foreach ($designs as $position => [$name, $type, $theme, $price, $description, $colors]) {
            InvitationDesign::firstOrCreate(['name' => $name], [
                'event_type' => $type,
                'theme' => $theme,
                'price' => $price,
                'description' => $description,
                'colors' => $colors ?: Themes::ALL[$theme]['colors'],
                'font' => Themes::ALL[$theme]['font'],
                'position' => $position,
            ]);
        }
    }
}
