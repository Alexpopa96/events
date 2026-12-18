<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingCompareTest extends TestCase
{
    use RefreshDatabase;

    private function listing(string $slug, string $status = 'published', ?int $price = null, array $benefits = []): void
    {
        $category = Category::firstOrCreate(['slug' => 'foto'], ['name' => 'Foto', 'is_active' => true]);
        $county = County::firstOrCreate(['name' => 'Cluj']);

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
            'benefits' => $benefits,
        ]);
    }

    public function test_it_lists_the_chosen_listings_in_the_order_given(): void
    {
        $this->listing('a', price: 1000, benefits: ['Album']);
        $this->listing('b', price: 800);

        $this->get(route('listings.compare', ['anunturi' => ['b', 'a']]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Listings/Compare')
                ->has('listings', 2)
                ->where('listings.0.slug', 'b')
                ->where('listings.1.benefits', ['Album']));
    }

    public function test_it_skips_hidden_listings_and_caps_the_list(): void
    {
        foreach (['a', 'b', 'c', 'd', 'e'] as $slug) {
            $this->listing($slug);
        }
        $this->listing('draft', 'draft');

        $this->get(route('listings.compare', ['anunturi' => ['draft', 'a', 'b', 'c', 'd', 'e']]))
            ->assertInertia(fn (Assert $page) => $page->has('listings', 3));
    }

    public function test_it_renders_empty_without_a_selection(): void
    {
        $this->get(route('listings.compare'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('listings', 0));
    }
}
