<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\AvailabilityBlock;
use App\Models\County;
use App\Models\Locality;
use App\Models\SavedSearch;
use App\Models\ProviderProfile;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingMapCountyTest extends TestCase
{
    use RefreshDatabase;

    private Category $photo;

    private Category $music;

    private County $cluj;

    private County $arad;

    protected function setUp(): void
    {
        parent::setUp();

        $this->photo = Category::create(['name' => 'Foto', 'slug' => 'foto', 'is_active' => true]);
        $this->music = Category::create(['name' => 'Muzica', 'slug' => 'muzica', 'is_active' => true]);
        $this->cluj = County::create(['name' => 'Cluj']);
        $this->arad = County::create(['name' => 'Arad']);
    }

    private function listing(string $slug, County $county, Category $category, string $status = 'published', ?int $price = null): ProviderProfile
    {
        $provider = ProviderProfile::create([
            'user_id' => User::factory()->create()->id,
            'company_name' => "Firma {$slug}",
            'cui' => (string) random_int(10000000, 99999999),
            'slug' => $slug,
            'county_id' => $county->id,
            'status' => 'active',
        ]);

        $provider->listings()->create([
            'category_id' => $category->id,
            'title' => $slug,
            'slug' => $slug,
            'county_id' => $county->id,
            'status' => $status,
            'published_at' => now(),
            'price_from' => $price,
            'price_type' => $price ? 'starting_from' : 'on_request',
        ]);

        return $provider;
    }

    public function test_it_previews_the_listings_of_one_county_with_the_total(): void
    {
        foreach (range(1, 6) as $i) {
            $this->listing("cluj-{$i}", $this->cluj, $this->photo);
        }
        $this->listing('arad-1', $this->arad, $this->photo);

        $this->getJson(route('listings.map.county', $this->cluj))
            ->assertOk()
            ->assertJsonPath('county.name', 'Cluj')
            ->assertJsonPath('total', 6)
            ->assertJsonCount(4, 'listings')
            ->assertJsonPath('categories.0', ['name' => 'Foto', 'count' => 6])
            ->assertJsonStructure(['listings' => [['slug', 'title', 'category', 'provider', 'price_from', 'price_type', 'cover_url', 'rating']]]);
    }

    public function test_it_follows_the_map_filters_and_hides_unpublished_listings(): void
    {
        $this->listing('photo', $this->cluj, $this->photo);
        $this->listing('band', $this->cluj, $this->music);
        $this->listing('draft', $this->cluj, $this->photo, 'draft');

        $this->getJson(route('listings.map.county', [$this->cluj, 'category' => 'muzica']))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('listings.0.slug', 'band');

        $this->getJson(route('listings.map.county', $this->cluj))
            ->assertJsonPath('total', 2);
    }

    public function test_a_county_without_listings_returns_an_empty_preview(): void
    {
        $this->getJson(route('listings.map.county', $this->arad))
            ->assertOk()
            ->assertJsonPath('total', 0)
            ->assertJsonCount(0, 'listings');
    }

    public function test_the_map_carries_the_average_price_of_each_county(): void
    {
        $this->listing('cheap', $this->cluj, $this->photo, price: 1000);
        $this->listing('dear', $this->cluj, $this->photo, price: 2000);
        $this->listing('on-request', $this->cluj, $this->photo);

        $this->get(route('listings.map'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('counties', fn ($counties) => collect($counties)->firstWhere('name', 'Cluj')['avg_price'] === 1500
                    && collect($counties)->firstWhere('name', 'Arad')['avg_price'] === null
                    && collect($counties)->firstWhere('name', 'Cluj')['avg_rating'] === null));
    }

    public function test_the_map_only_counts_listings_that_are_free_on_the_chosen_day(): void
    {
        $day = now()->addDays(10)->toDateString();
        $busy = $this->listing('busy', $this->cluj, $this->photo);
        $this->listing('free', $this->cluj, $this->photo);
        AvailabilityBlock::create(['provider_profile_id' => $busy->id, 'date' => $day, 'source' => 'manual']);

        $this->get(route('listings.map', ['available_on' => $day]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('total', 1)
                ->where('filters.available_on', $day)
                ->where('counties', fn ($counties) => collect($counties)->firstWhere('name', 'Cluj')['count'] === 1));

        $this->getJson(route('listings.map.county', [$this->cluj, 'available_on' => $day]))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('listings.0.slug', 'free');

        $this->get(route('listings.map', ['available_on' => now()->subDay()->toDateString()]))->assertSessionHasErrors('available_on');
    }

    public function test_the_map_knows_which_counties_the_client_already_has_an_alert_for(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        $client = User::factory()->create(['status' => true]);
        $client->assignRole('client');

        SavedSearch::create(['user_id' => $client->id, 'name' => 'Cluj', 'filters' => ['county_ids' => [$this->cluj->id]]]);
        SavedSearch::create(['user_id' => $client->id, 'name' => 'Arad foto', 'filters' => ['county_ids' => [$this->arad->id], 'categories' => ['foto']]]);
        SavedSearch::create(['user_id' => $client->id, 'name' => 'Cu pret', 'filters' => ['county_ids' => [$this->arad->id], 'price_max' => 500]]);

        $this->actingAs($client)->get(route('listings.map'))
            ->assertInertia(fn (Assert $page) => $page->where('alertCountyIds', [$this->cluj->id]));

        // The same county with a different category is a different alert.
        $this->actingAs($client)->get(route('listings.map', ['category' => 'foto']))
            ->assertInertia(fn (Assert $page) => $page->where('alertCountyIds', [$this->arad->id]));

        auth()->logout();
        $this->get(route('listings.map'))->assertInertia(fn (Assert $page) => $page->where('alertCountyIds', []));
    }

    public function test_the_providers_map_counts_each_provider_once_per_county_it_serves(): void
    {
        // Two listings of the same provider are one provider.
        $busy = $this->listing('busy', $this->cluj, $this->photo, price: 3000);
        $busy->listings()->create([
            'category_id' => $this->music->id, 'title' => 'second', 'slug' => 'second', 'county_id' => $this->cluj->id,
            'status' => 'published', 'published_at' => now(), 'price_from' => 1000, 'price_type' => 'starting_from',
        ]);
        $this->listing('other', $this->cluj, $this->photo, price: 2000);
        $this->listing('arad', $this->arad, $this->photo);
        $this->listing('draft', $this->arad, $this->photo, 'draft');

        $this->get(route('providers.map'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Providers/Map')
                ->where('total', 3)
                ->where('counties', fn ($counties) => collect($counties)->firstWhere('name', 'Cluj')['count'] === 2
                    // Each provider's cheapest listing: (1000 + 2000) / 2.
                    && collect($counties)->firstWhere('name', 'Cluj')['avg_price'] === 1500
                    && collect($counties)->firstWhere('name', 'Arad')['count'] === 1));

        $this->get(route('providers.map', ['category' => 'muzica']))
            ->assertInertia(fn (Assert $page) => $page->where('total', 1));
    }

    public function test_the_providers_map_previews_providers_not_listings(): void
    {
        $this->listing('first', $this->cluj, $this->photo, price: 1200);
        $this->listing('second', $this->cluj, $this->music);
        $this->listing('elsewhere', $this->arad, $this->photo);

        $this->getJson(route('providers.map.county', $this->cluj))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'listings')
            ->assertJsonStructure(['categories', 'listings' => [['slug', 'title', 'category', 'price_from', 'price_type', 'cover_url', 'rating']]]);

        $this->getJson(route('providers.map.county', [$this->cluj, 'category' => 'muzica']))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('listings.0.title', 'Firma second');
    }

    public function test_the_providers_map_can_be_searched_by_name(): void
    {
        $this->listing('aurora', $this->cluj, $this->photo);
        $this->listing('zenit', $this->cluj, $this->photo);

        $this->get(route('providers.map', ['q' => 'Aurora']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('total', 1)
                ->where('filters.q', 'Aurora'));

        $this->getJson(route('providers.map.county', [$this->cluj, 'q' => 'Zenit']))
            ->assertJsonPath('total', 1)
            ->assertJsonPath('listings.0.title', 'Firma zenit');
    }

    public function test_the_preview_lists_the_busiest_towns_of_the_county(): void
    {
        $town = Locality::create(['county_id' => $this->cluj->id, 'name' => 'Turda', 'latitude' => 46.5667, 'longitude' => 23.7833]);
        $elsewhere = Locality::create(['county_id' => $this->arad->id, 'name' => 'Ineu']);

        foreach (['a', 'b'] as $slug) {
            $this->listing($slug, $this->cluj, $this->photo)->listings()->update(['locality_id' => $town->id]);
            $this->listing("p{$slug}", $this->cluj, $this->photo)->update(['locality_id' => $town->id]);
        }
        // A listing based in Arad that also serves Cluj must not put Ineu on Cluj's list.
        $this->listing('visitor', $this->arad, $this->photo)->listings()->update(['locality_id' => $elsewhere->id, 'serves_nationwide' => true]);

        $this->getJson(route('listings.map.county', $this->cluj))
            ->assertJsonPath('localities', [['name' => 'Turda', 'count' => 2]])
            ->assertJsonPath('pins', [['name' => 'Turda', 'lat' => 46.5667, 'lon' => 23.7833, 'count' => 2]]);

        $this->getJson(route('providers.map.county', $this->cluj))
            ->assertJsonPath('localities', [['name' => 'Turda', 'count' => 2]])
            ->assertJsonPath('pins.0.name', 'Turda');
    }
}
