<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\ListingDiscount;
use App\Models\ProviderProfile;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingDiscountTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private County $county;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $this->category = Category::create(['slug' => 'fotografie', 'name' => 'Fotografie']);
        $this->county = County::create(['name' => 'Cluj']);
    }

    private function makeListing(string $slug = 'foto'): Listing
    {
        $user = User::factory()->create(['status' => true, 'email_verified_at' => now()]);
        $user->assignRole('furnizor');

        $profile = ProviderProfile::create([
            'user_id' => $user->id,
            'company_name' => "Firma {$slug}",
            'cui' => (string) random_int(10000000, 99999999),
            'slug' => "firma-{$slug}",
            'county_id' => $this->county->id,
            'status' => 'active',
        ]);

        return $profile->listings()->create([
            'category_id' => $this->category->id,
            'title' => $slug,
            'slug' => $slug,
            'status' => 'published',
            'price_type' => 'starting_from',
            'price_from' => 1000,
        ]);
    }

    private function payload(Listing $listing, array $overrides = []): array
    {
        return ['listing_ids' => [$listing->id], 'type' => 'percent', 'percent' => 20, 'weekdays' => [4, 1, 2, 3], ...$overrides];
    }

    public function test_provider_adds_a_discount_that_shows_on_the_listing(): void
    {
        $listing = $this->makeListing();

        $this->actingAs($listing->providerProfile->user)
            ->post(route('provider.discounts.store'), $this->payload($listing))
            ->assertSessionHasNoErrors();

        $this->assertSame('-20% luni–joi', ListingDiscount::first()->label());

        $this->get(route('listings.show', $listing->slug))
            ->assertInertia(fn (Assert $page) => $page->has('discounts', 1)->where('discounts.0.label', '-20% luni–joi'));
        $this->get(route('listings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('listings.data.0.discount_label', '-20% luni–joi'));
    }

    public function test_paused_and_expired_discounts_are_not_shown_to_clients(): void
    {
        $listing = $this->makeListing();
        $profile = $listing->providerProfile;

        $paused = $profile->discounts()->create(['type' => 'percent', 'percent' => 10, 'is_active' => false]);
        $expired = $profile->discounts()->create(['type' => 'percent', 'percent' => 15, 'book_until' => now()->subDay()]);
        $listing->discounts()->attach([$paused->id, $expired->id]);

        $this->assertSame('paused', $paused->fresh()->status());
        $this->assertSame('expired', $expired->status());
        $this->get(route('listings.show', $listing->slug))
            ->assertInertia(fn (Assert $page) => $page->has('discounts', 0));
    }

    public function test_the_special_price_must_be_below_the_regular_one(): void
    {
        $listing = $this->makeListing();

        $this->actingAs($listing->providerProfile->user)
            ->post(route('provider.discounts.store'), $this->payload($listing, ['type' => 'price', 'price' => 1200]))
            ->assertSessionHasErrors('price');

        $this->assertSame(0, ListingDiscount::count());
    }

    public function test_a_provider_cannot_touch_another_providers_listing_or_discount(): void
    {
        $listing = $this->makeListing();
        $other = $this->makeListing('video')->providerProfile->user;
        $discount = $listing->providerProfile->discounts()->create(['type' => 'percent', 'percent' => 10]);

        $this->actingAs($other)->post(route('provider.discounts.store'), $this->payload($listing))->assertSessionHasErrors('listing_ids.0');
        $this->actingAs($other)->patch(route('provider.discounts.toggle', $discount))->assertNotFound();
        $this->actingAs($other)->delete(route('provider.discounts.destroy', $discount))->assertNotFound();
        $this->assertSame(1, ListingDiscount::count());
    }

    public function test_the_provider_page_lists_the_discounts(): void
    {
        $listing = $this->makeListing();
        $discount = $listing->providerProfile->discounts()->create([
            'type' => 'bonus', 'bonus' => 'O oră în plus', 'starts_on' => '2026-01-10', 'ends_on' => '2026-03-31', 'repeats_yearly' => true,
        ]);
        $discount->listings()->attach($listing);

        $this->actingAs($listing->providerProfile->user)->get(route('provider.discounts.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Provider/Discounts/Index')
                ->where('discounts.0.label', 'O oră în plus 10 ian – 31 mar')
                ->where('discounts.0.status', 'active'));
    }
}
