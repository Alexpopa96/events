<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class County extends Model
{
    protected $fillable = [
        'name',
        'slug',
    ];

    /**
     * County names are stored without diacritics (they come that way from the localities
     * import, which also matches on them), so copy shown to people uses these instead.
     */
    private const DISPLAY_NAMES = [
        'arges' => 'Argeș',
        'bacau' => 'Bacău',
        'bistrita-nasaud' => 'Bistrița-Năsăud',
        'botosani' => 'Botoșani',
        'braila' => 'Brăila',
        'brasov' => 'Brașov',
        'bucuresti' => 'București',
        'buzau' => 'Buzău',
        'calarasi' => 'Călărași',
        'caras-severin' => 'Caraș-Severin',
        'constanta' => 'Constanța',
        'dambovita' => 'Dâmbovița',
        'galati' => 'Galați',
        'ialomita' => 'Ialomița',
        'iasi' => 'Iași',
        'maramures' => 'Maramureș',
        'mehedinti' => 'Mehedinți',
        'mures' => 'Mureș',
        'neamt' => 'Neamț',
        'salaj' => 'Sălaj',
        'timis' => 'Timiș',
        'valcea' => 'Vâlcea',
    ];

    /** Counties that share a border, by slug. Listed once per pair: {@see self::neighbourSlugs()} makes it symmetric. */
    private const BORDERS = [
        'alba' => ['arad', 'bihor', 'cluj', 'hunedoara', 'mures', 'sibiu'],
        'arad' => ['bihor', 'hunedoara', 'timis'],
        'arges' => ['brasov', 'dambovita', 'olt', 'teleorman', 'valcea', 'sibiu'],
        'bacau' => ['covasna', 'harghita', 'neamt', 'vaslui', 'vrancea'],
        'bihor' => ['cluj', 'salaj', 'satu-mare'],
        'bistrita-nasaud' => ['cluj', 'maramures', 'mures', 'suceava'],
        'botosani' => ['iasi', 'suceava'],
        'braila' => ['buzau', 'galati', 'ialomita', 'tulcea', 'vrancea'],
        'brasov' => ['buzau', 'covasna', 'dambovita', 'harghita', 'mures', 'prahova', 'sibiu'],
        'bucuresti' => ['ilfov'],
        'buzau' => ['covasna', 'ialomita', 'prahova', 'vrancea'],
        'calarasi' => ['constanta', 'giurgiu', 'ialomita', 'ilfov'],
        'caras-severin' => ['gorj', 'hunedoara', 'mehedinti', 'timis'],
        'cluj' => ['mures', 'salaj'],
        'constanta' => ['ialomita', 'tulcea'],
        'covasna' => ['harghita', 'vrancea'],
        'dambovita' => ['ilfov', 'prahova'],
        'dolj' => ['gorj', 'mehedinti', 'olt', 'valcea'],
        'galati' => ['tulcea', 'vaslui', 'vrancea'],
        'giurgiu' => ['ilfov', 'teleorman'],
        'gorj' => ['hunedoara', 'mehedinti', 'valcea'],
        'harghita' => ['mures', 'neamt', 'suceava'],
        'hunedoara' => ['timis', 'valcea'],
        'ialomita' => ['ilfov', 'prahova'],
        'iasi' => ['neamt', 'suceava', 'vaslui'],
        'maramures' => ['salaj', 'satu-mare', 'suceava'],
        'mures' => ['sibiu'],
        'neamt' => ['suceava', 'vaslui'],
        'olt' => ['teleorman'],
        'prahova' => ['ilfov'],
        'salaj' => ['satu-mare'],
        'sibiu' => ['valcea'],
        'vaslui' => ['vrancea'],
    ];

    /** @return list<string> */
    private static function neighbourSlugs(string $slug): array
    {
        $neighbours = self::BORDERS[$slug] ?? [];

        foreach (self::BORDERS as $other => $borders) {
            if (in_array($slug, $borders, true)) {
                $neighbours[] = $other;
            }
        }

        return array_values(array_unique($neighbours));
    }

    /** The county together with every county that borders it: at most one county away. */
    public static function idsWithinOneCounty(int $countyId): array
    {
        $county = self::find($countyId);

        if (! $county) {
            return [$countyId];
        }

        return self::whereIn('slug', [$county->slug, ...self::neighbourSlugs($county->slug)])->pluck('id')->all();
    }

    public function displayName(): string
    {
        return self::DISPLAY_NAMES[$this->slug] ?? $this->name;
    }

    /**
     * "județul Cluj", or just "București" — the capital is a municipality, not a county.
     */
    public function regionLabel(): string
    {
        return $this->slug === 'bucuresti' ? $this->displayName() : "județul {$this->displayName()}";
    }

    protected static function booted(): void
    {
        static::saving(fn (County $county) => $county->slug ??= Str::slug($county->name));
    }

    public function localities(): HasMany
    {
        return $this->hasMany(Locality::class);
    }
}
