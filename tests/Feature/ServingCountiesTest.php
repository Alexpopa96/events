<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\County;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Support\Listings\CountyCounts;
use App\Support\Personalization\Recommendations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServingCountiesTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private County $prahova;

    private County $dambovita;

    private County $cluj;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Foto', 'slug' => 'foto', 'is_active' => true]);
        $this->prahova = County::create(['name' => 'Prahova']);
        $this->dambovita = County::create(['name' => 'Dambovita']);
        $this->cluj = County::create(['name' => 'Cluj']);
    }

    /** A published listing based in $home, serving $extra counties or the whole country. */
    private function listing(string $slug, County $home, array $extra = [], bool $nationwide = false, ?ProviderProfile $provider = null): Listing
    {
        $provider ??= ProviderProfile::create([
            'user_id' => User::factory()->create()->id,
            'company_name' => $slug,
            'cui' => (string) random_int(10000000, 99999999),
            'slug' => $slug,
            'county_id' => $home->id,
            'status' => 'active',
        ]);

        $listing = $provider->listings()->create([
            'category_id' => $this->category->id,
            'title' => $slug,
            'slug' => $slug,
            'county_id' => $home->id,
            'serves_nationwide' => $nationwide,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $listing->servedCounties()->attach(collect($extra)->map->id->all());

        return $listing;
    }

    private function slugsServing(County ...$counties): array
    {
        return Listing::query()->servingCounties(collect($counties)->map->id->all())->orderBy('slug')->pluck('slug')->all();
    }

    public function test_a_listing_serves_its_home_county_its_extra_counties_and_the_whole_country_when_asked(): void
    {
        $this->listing('local', $this->prahova);
        $this->listing('travels', $this->prahova, extra: [$this->dambovita]);
        $this->listing('national', $this->cluj, nationwide: true);

        $this->assertSame(['local', 'national', 'travels'], $this->slugsServing($this->prahova));
        $this->assertSame(['national', 'travels'], $this->slugsServing($this->dambovita));
        $this->assertSame(['national'], $this->slugsServing($this->cluj, $this->cluj));
        $this->assertSame(['local', 'national', 'travels'], $this->slugsServing($this->prahova, $this->cluj));
        // No counties is no restriction.
        $this->assertCount(3, Listing::query()->servingCounties([])->get());
    }

    public function test_county_filters_and_pages_include_served_listings_with_local_ones_first(): void
    {
        $this->listing('national', $this->cluj, nationwide: true);
        $this->listing('travels', $this->cluj, extra: [$this->prahova]);
        $this->listing('local', $this->prahova);
        $this->listing('elsewhere', $this->cluj);

        $this->get(route('categories.county', [$this->category->slug, $this->prahova->slug]))
            ->assertInertia(fn ($page) => $page
                ->where('listings.data.0.slug', 'local')
                ->where('listings.data.1.slug', 'travels')
                ->where('listings.data.2.slug', 'national')
                ->has('listings.data', 3));

        $this->get(route('listings.index', ['county_ids' => [$this->prahova->id]]))
            ->assertInertia(fn ($page) => $page->has('listings.data', 3));

        $this->get(route('providers.index', ['county_ids' => [$this->prahova->id]]))
            ->assertInertia(fn ($page) => $page->has('providers.data', 3));
    }

    public function test_a_chosen_sort_is_not_overridden_by_proximity(): void
    {
        $this->listing('local', $this->prahova)->update(['price_type' => 'fixed', 'price_from' => 900]);
        $this->listing('travels', $this->cluj, extra: [$this->prahova])->update(['price_type' => 'fixed', 'price_from' => 100]);

        $this->get(route('categories.county', [$this->category->slug, $this->prahova->slug, 'sort' => 'price_asc']))
            ->assertInertia(fn ($page) => $page->where('listings.data.0.slug', 'travels'));
    }

    public function test_county_counts_match_what_picking_the_county_returns(): void
    {
        $this->listing('local', $this->prahova);
        $this->listing('travels', $this->prahova, extra: [$this->dambovita]);
        $this->listing('national', $this->cluj, nationwide: true);
        // Listing the home county as an extra one must not count it twice.
        $this->listing('redundant', $this->prahova, extra: [$this->prahova]);

        $counts = CountyCounts::of(Listing::query()->publiclyVisible());

        $this->assertSame(4, $counts[$this->prahova->id]);
        $this->assertSame(2, $counts[$this->dambovita->id]);
        $this->assertSame(1, $counts[$this->cluj->id]);

        foreach ([$this->prahova, $this->dambovita, $this->cluj] as $county) {
            $this->assertSame($counts[$county->id], Listing::query()->publiclyVisible()->servingCounties([$county->id])->count());
        }
    }

    public function test_provider_counts_are_once_per_provider(): void
    {
        $first = $this->listing('one', $this->prahova, extra: [$this->dambovita]);
        $this->listing('two', $this->prahova, extra: [$this->dambovita], provider: $first->providerProfile);
        $this->listing('other', $this->cluj, nationwide: true);

        $counts = CountyCounts::of(Listing::query()->publiclyVisible(), 'listings.provider_profile_id');

        $this->assertSame(2, $counts[$this->prahova->id]);
        $this->assertSame(2, $counts[$this->dambovita->id]);
        $this->assertSame(1, $counts[$this->cluj->id]);
    }

    public function test_the_map_counts_served_counties_and_totals_listings_once(): void
    {
        $this->listing('travels', $this->prahova, extra: [$this->dambovita]);
        $this->listing('national', $this->cluj, nationwide: true);

        $this->get(route('listings.map'))->assertInertia(fn ($page) => $page
            ->where('total', 2)
            ->where('counties', fn ($counties) => collect($counties)->pluck('count', 'name')->all() === ['Cluj' => 1, 'Dambovita' => 2, 'Prahova' => 2]));
    }

    public function test_recommendations_rank_based_in_the_county_above_serving_it(): void
    {
        $this->listing('national', $this->cluj, nationwide: true);
        $this->listing('travels', $this->cluj, extra: [$this->prahova]);
        $this->listing('local', $this->prahova);
        $this->listing('elsewhere', $this->cluj);

        $event = new ClientEvent(['county_id' => $this->prahova->id]);

        $this->assertSame(
            ['local', 'travels', 'national', 'elsewhere'],
            Recommendations::order(Listing::query(), $event)->orderBy('slug')->pluck('slug')->all()
        );
    }
}
