<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ServiceAreaMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'database/migrations/2026_12_15_110000_add_service_area_to_listings_table.php';

    private function profile(County $county, Locality $locality): ProviderProfile
    {
        return ProviderProfile::create([
            'user_id' => User::factory()->create()->id,
            'company_name' => 'Firma '.$county->name,
            'cui' => (string) random_int(10000000, 99999999),
            'slug' => 'firma-'.$county->slug,
            'county_id' => $county->id,
            'locality_id' => $locality->id,
            'status' => 'active',
        ]);
    }

    private function listing(ProviderProfile $profile, string $slug, array $place): int
    {
        return $profile->listings()->create([
            'category_id' => Category::firstOrCreate(['slug' => 'foto'], ['name' => 'Foto', 'is_active' => true])->id,
            'title' => $slug,
            'slug' => $slug,
            'status' => 'draft',
        ] + $place)->id;
    }

    public function test_listings_without_a_place_inherit_the_providers_and_others_are_left_alone(): void
    {
        $prahova = County::create(['name' => 'Prahova']);
        $ploiesti = Locality::create(['county_id' => $prahova->id, 'name' => 'Ploiesti']);
        $cluj = County::create(['name' => 'Cluj']);
        $clujNapoca = Locality::create(['county_id' => $cluj->id, 'name' => 'Cluj-Napoca']);
        $profile = $this->profile($prahova, $ploiesti);

        // Back to the schema before the migration, then data as it was before it too.
        $this->artisan('migrate:rollback', ['--path' => self::MIGRATION])->assertSuccessful();
        $this->assertFalse(Schema::hasColumn('listings', 'serves_nationwide'));

        $empty = $this->listing($profile, 'fara-loc', []);
        $chosen = $this->listing($profile, 'cu-loc', ['county_id' => $cluj->id, 'locality_id' => $clujNapoca->id]);
        $countyOnly = $this->listing($profile, 'doar-judet', ['county_id' => $cluj->id]);

        $this->artisan('migrate', ['--path' => self::MIGRATION])->assertSuccessful();

        $this->assertEquals([$prahova->id, $ploiesti->id], [DB::table('listings')->where('id', $empty)->value('county_id'), DB::table('listings')->where('id', $empty)->value('locality_id')]);
        // A place the provider chose is never overwritten, a missing locality is not guessed.
        $this->assertEquals([$cluj->id, $clujNapoca->id], [DB::table('listings')->where('id', $chosen)->value('county_id'), DB::table('listings')->where('id', $chosen)->value('locality_id')]);
        $this->assertEquals([$cluj->id, null], [DB::table('listings')->where('id', $countyOnly)->value('county_id'), DB::table('listings')->where('id', $countyOnly)->value('locality_id')]);
        $this->assertFalse(Listing::find($empty)->serves_nationwide);
    }

    public function test_a_listing_can_serve_extra_counties(): void
    {
        $prahova = County::create(['name' => 'Prahova']);
        $extra = County::create(['name' => 'Dambovita']);
        $profile = $this->profile($prahova, Locality::create(['county_id' => $prahova->id, 'name' => 'Ploiesti']));
        $listing = Listing::find($this->listing($profile, 'anunt', ['county_id' => $prahova->id]));

        $listing->servedCounties()->attach($extra);
        $listing->servedCounties()->syncWithoutDetaching([$extra->id]);

        $this->assertSame([$extra->id], $listing->servedCounties()->pluck('counties.id')->all());

        $listing->delete();
        $this->assertSame(0, DB::table('listing_county')->count());
    }

    public function test_built_in_plans_get_their_county_limits(): void
    {
        $this->seed(\Database\Seeders\SubscriptionPlanSeeder::class);

        $limits = DB::table('subscription_plans')->pluck('max_service_counties', 'slug')->all();

        $this->assertSame(['gratuit' => 1, 'standard' => 5, 'premium' => null], $limits);
    }
}
