<?php

namespace Tests\Feature;

use App\Models\County;
use App\Models\Locality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeocodeLocalitiesTest extends TestCase
{
    use RefreshDatabase;

    public function test_fills_coordinates_from_geonames_dump_and_prefers_most_populated(): void
    {
        $cluj = County::create(['name' => 'Cluj', 'slug' => 'cluj']);
        $found = Locality::create(['county_id' => $cluj->id, 'name' => 'Cluj-Napoca', 'latitude' => 46.0, 'longitude' => 23.0]);
        $other = Locality::create(['county_id' => $cluj->id, 'name' => 'Necunoscut', 'latitude' => 46.0, 'longitude' => 23.0]);

        $row = fn ($name, $lat, $lon, $adm, $pop) => implode("\t", [1, $name, $name, '', $lat, $lon, 'P', 'PPL', 'RO', '', $adm, '', '', '', $pop])."\n";
        $file = tempnam(sys_get_temp_dir(), 'geo');
        file_put_contents($file, $row('Cluj-Napoca', '46.7712000', '23.6236000', '13', 300000).$row('Cluj-Napoca', '10.0', '10.0', '13', 5));

        $this->artisan('localities:geocode', ['file' => $file])->assertSuccessful();

        $this->assertEquals('46.7712000', $found->fresh()->latitude);
        $this->assertEquals('23.6236000', $found->fresh()->longitude);
        $this->assertEquals('46.0000000', $other->fresh()->latitude);
        unlink($file);
    }
}
