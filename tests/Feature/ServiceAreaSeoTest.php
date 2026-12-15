<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ServiceAreaSeoTest extends TestCase
{
    use RefreshDatabase;

    private Category $photo;

    private Category $music;

    private County $prahova;

    private County $dambovita;

    private County $cluj;

    protected function setUp(): void
    {
        parent::setUp();

        $this->photo = Category::create(['slug' => 'fotograf', 'name' => 'Fotograf', 'is_active' => true]);
        $this->music = Category::create(['slug' => 'dj', 'name' => 'DJ', 'is_active' => true]);
        $this->prahova = County::create(['name' => 'Prahova']);
        $this->dambovita = County::create(['name' => 'Dambovita']);
        $this->cluj = County::create(['name' => 'Cluj']);
    }

    private function listing(string $slug, County $home, array $extra = [], bool $nationwide = false, ?Category $category = null, array $eventTypes = []): Listing
    {
        $provider = ProviderProfile::create([
            'user_id' => User::factory()->create()->id,
            'company_name' => $slug,
            'cui' => (string) random_int(10000000, 99999999),
            'slug' => $slug,
            'county_id' => $home->id,
            'status' => 'active',
        ]);

        $listing = $provider->listings()->create([
            'category_id' => ($category ?? $this->photo)->id,
            'title' => $slug,
            'slug' => $slug,
            'county_id' => $home->id,
            'serves_nationwide' => $nationwide,
            'event_types' => $eventTypes ?: null,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $listing->servedCounties()->attach($extra);

        return $listing;
    }

    private function assertRobots(string $path, string $robots): void
    {
        $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page->where('seo.robots', $robots));
    }

    public function test_the_sitemap_lists_the_counties_a_listing_lists_by_choice(): void
    {
        $this->listing('travels', $this->prahova, extra: [$this->dambovita->id]);

        $this->get('/sitemap.xml')
            ->assertSee('<loc>'.url('/categorii/fotograf/prahova').'</loc>', false)
            ->assertSee('<loc>'.url('/categorii/fotograf/dambovita').'</loc>', false)
            ->assertDontSee('/categorii/fotograf/cluj');
    }

    public function test_serving_the_whole_country_adds_no_county_pages_to_the_sitemap(): void
    {
        $this->listing('national', $this->prahova, nationwide: true);

        $this->get('/sitemap.xml')
            ->assertSee('<loc>'.url('/categorii/fotograf/prahova').'</loc>', false)
            ->assertDontSee('/categorii/fotograf/dambovita')
            ->assertDontSee('/categorii/fotograf/cluj');
    }

    public function test_event_pages_for_an_extra_county_need_a_listing_tagged_for_the_event(): void
    {
        $this->listing('nunti', $this->prahova, extra: [$this->dambovita->id], eventTypes: ['nunta']);

        $this->get('/sitemap.xml')
            ->assertSee('<loc>'.url('/nunta/fotograf/dambovita').'</loc>', false)
            ->assertDontSee('/botez/fotograf/dambovita');
    }

    public function test_a_county_page_with_only_countrywide_listings_shows_them_but_is_not_indexed(): void
    {
        $this->listing('national', $this->prahova, nationwide: true);

        $this->get('/categorii/fotograf/cluj')
            ->assertInertia(fn (Assert $page) => $page
                ->has('listings.data', 1)
                ->where('stats.listingsCount', 1)
                ->where('stats.localCount', 0)
                ->where('seo.robots', 'noindex, follow'));
    }

    public function test_a_county_page_is_indexed_once_a_listing_is_anchored_there(): void
    {
        $this->listing('national', $this->prahova, nationwide: true);
        $this->assertRobots('/categorii/fotograf/dambovita', 'noindex, follow');

        $this->listing('travels', $this->cluj, extra: [$this->dambovita->id]);
        $this->assertRobots('/categorii/fotograf/dambovita', 'index, follow');
        // The home county counts too.
        $this->assertRobots('/categorii/fotograf/cluj', 'index, follow');
    }

    public function test_internal_links_reach_every_county_a_listing_belongs_to(): void
    {
        $this->listing('travels', $this->prahova, extra: [$this->dambovita->id]);
        $this->listing('national', $this->cluj, nationwide: true);

        $this->get('/categorii/fotograf')
            ->assertInertia(fn (Assert $page) => $page->where('places.0.items', fn ($items) => collect($items)->pluck('count', 'name')->sortKeys()->all() === ['Cluj' => 1, 'Dâmbovița' => 1, 'Prahova' => 1]));
    }

    public function test_a_county_page_links_the_other_categories_and_counties_of_listings_anchored_there(): void
    {
        $this->listing('travels', $this->prahova, extra: [$this->dambovita->id]);
        $this->listing('dj-travels', $this->prahova, extra: [$this->dambovita->id], category: $this->music);
        // Based in Cluj and serving the whole country: not anchored in Dâmbovița, so no link from it.
        $this->listing('dj-national', $this->cluj, nationwide: true, category: $this->music);

        $this->get('/categorii/fotograf/dambovita')
            ->assertInertia(fn (Assert $page) => $page->where('places', function ($groups) {
                $groups = collect($groups)->keyBy('title');
                $categories = collect($groups->get('Alte categorii în județul Dâmbovița')['items'] ?? []);
                $counties = collect($groups->get('Fotograf în alte județe')['items'] ?? []);

                return $categories->pluck('name')->all() === ['DJ'] && $categories->first()['count'] === 1
                    && $counties->pluck('name')->sort()->values()->all() === ['Prahova'];
            }));
    }
}
