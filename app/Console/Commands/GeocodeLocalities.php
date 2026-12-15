<?php

namespace App\Console\Commands;

use App\Models\County;
use App\Models\Locality;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Sets real GPS coordinates on localities from a GeoNames "RO.txt" dump
 * (https://download.geonames.org/export/dump/RO.zip, CC BY 4.0 — credit GeoNames).
 * Matches by county + normalised name; on duplicates the most populated place wins.
 */
class GeocodeLocalities extends Command
{
    protected $signature = 'localities:geocode {file : Path to GeoNames RO.txt} {--dry-run}';

    protected $description = 'Fill locality latitude/longitude from a GeoNames Romania dump';

    /** GeoNames admin1 code => county slug. */
    private const ADMIN1 = [
        '01' => 'alba', '02' => 'arad', '03' => 'arges', '04' => 'bacau',
        '05' => 'bihor', '06' => 'bistrita-nasaud', '07' => 'botosani', '08' => 'brasov',
        '09' => 'braila', '10' => 'bucuresti', '11' => 'buzau', '12' => 'caras-severin',
        '13' => 'cluj', '14' => 'constanta', '15' => 'covasna', '16' => 'dambovita',
        '17' => 'dolj', '18' => 'galati', '19' => 'gorj', '20' => 'harghita',
        '21' => 'hunedoara', '22' => 'ialomita', '23' => 'iasi', '25' => 'maramures',
        '26' => 'mehedinti', '27' => 'mures', '28' => 'neamt', '29' => 'olt',
        '30' => 'prahova', '31' => 'salaj', '32' => 'satu-mare', '33' => 'sibiu',
        '34' => 'suceava', '35' => 'teleorman', '36' => 'timis', '37' => 'tulcea',
        '38' => 'vaslui', '39' => 'valcea', '40' => 'vrancea', '41' => 'calarasi',
        '42' => 'giurgiu', '43' => 'ilfov',
    ];

    public function handle(): int
    {
        $path = $this->argument('file');
        if (! is_readable($path)) {
            $this->error("Cannot read {$path}");

            return self::FAILURE;
        }

        $index = $this->index($path);
        $countyIds = County::pluck('id', 'slug');
        $total = $matched = 0;

        foreach (Locality::query()->cursor() as $locality) {
            $total++;
            $slug = $countyIds->search($locality->county_id);
            $hit = $index[$slug][Str::slug($locality->name)] ?? null;
            if (! $hit) {
                continue;
            }
            $matched++;
            if (! $this->option('dry-run')) {
                $locality->forceFill(['latitude' => $hit[0], 'longitude' => $hit[1]])->saveQuietly();
            }
        }

        $this->info("Matched {$matched} of {$total} localities (".($total ? round($matched / $total * 100, 1) : 0).'%).');

        return self::SUCCESS;
    }

    /** @return array<string, array<string, array{0: string, 1: string, 2: int}>> */
    private function index(string $path): array
    {
        $index = [];
        $handle = fopen($path, 'r');

        while (($line = fgets($handle)) !== false) {
            $c = explode("\t", rtrim($line, "\r\n"));
            if (count($c) < 15 || $c[6] !== 'P') {
                continue;
            }
            $county = self::ADMIN1[$c[10]] ?? null;
            if (! $county) {
                continue;
            }
            $population = (int) $c[14];
            $names = array_merge([$c[1], $c[2]], $c[3] === '' ? [] : explode(',', $c[3]));

            foreach (array_unique(array_filter(array_map(fn ($n) => Str::slug($n), $names))) as $slug) {
                $current = $index[$county][$slug] ?? null;
                // The official/ascii names outrank alternate names only through population ties, keep it simple.
                if (! $current || $population > $current[2]) {
                    $index[$county][$slug] = [$c[4], $c[5], $population];
                }
            }
        }
        fclose($handle);

        return $index;
    }
}
