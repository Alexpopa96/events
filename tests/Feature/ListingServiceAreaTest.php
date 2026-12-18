<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\ProviderProfile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ListingServiceAreaTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ProviderProfile $profile;

    private Category $category;

    private County $prahova;

    private Locality $ploiesti;

    private County $dambovita;

    private County $cluj;

    private County $buzau;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);

        $this->user = User::factory()->create(['status' => true]);
        $this->user->assignRole('furnizor');
        $this->profile = ProviderProfile::create(['user_id' => $this->user->id, 'company_name' => 'Foto SRL', 'slug' => 'foto-srl', 'status' => 'active']);
        $this->category = Category::create(['name' => 'Fotograf', 'slug' => 'fotograf', 'is_active' => true]);

        $this->prahova = County::create(['name' => 'Prahova']);
        $this->ploiesti = Locality::create(['county_id' => $this->prahova->id, 'name' => 'Ploiesti']);
        $this->dambovita = County::create(['name' => 'Dambovita']);
        $this->cluj = County::create(['name' => 'Cluj']);
        $this->buzau = County::create(['name' => 'Buzau']);
    }

    private function onPlan(string $slug): void
    {
        $this->profile->subscriptions()->update(['status' => 'canceled']);
        // The acting user keeps the profile (and its cached plan) it was loaded with.
        $this->user = $this->user->fresh();
        $this->profile->subscriptions()->create([
            'subscription_plan_id' => SubscriptionPlan::where('slug', $slug)->value('id'),
            'status' => 'active',
            'starts_at' => now()->subDay(),
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Foto nunta',
            'category_id' => $this->category->id,
            'price_type' => 'on_request',
            'deposit_type' => 'none',
            'county_id' => $this->prahova->id,
            'locality_id' => $this->ploiesti->id,
        ];
    }

    private function create(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->user)->post(route('provider.listings.store'), $this->payload($overrides));
    }

    private function draft(array $attributes = []): Listing
    {
        return $this->profile->listings()->create($attributes + [
            'category_id' => $this->category->id,
            'title' => 'Foto',
            'slug' => 'foto-'.random_int(1000, 9999),
            'status' => 'draft',
        ]);
    }

    private function update(Listing $listing, string $action, array $overrides = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->user)->put(route('provider.listings.update', $listing), $this->payload($overrides) + ['action' => $action]);
    }

    public function test_the_free_plan_covers_only_the_home_county(): void
    {
        $this->create(['service_county_ids' => [$this->dambovita->id]])->assertSessionHasErrors('service_county_ids');
        $this->assertSame(0, Listing::count());

        $this->create()->assertSessionHasNoErrors();
        $this->assertSame([], Listing::sole()->servedCounties()->pluck('counties.id')->all());
    }

    public function test_a_paid_plan_allows_extra_counties_up_to_its_limit(): void
    {
        $this->onPlan('standard');

        // 5 counties including the home one: four extras fit, a fifth does not.
        $more = collect(['A', 'B'])->map(fn ($name) => County::create(['name' => $name])->id);

        $this->create(['service_county_ids' => [$this->dambovita->id, $this->cluj->id, $this->buzau->id, ...$more]])
            ->assertSessionHasErrors('service_county_ids');

        $this->create(['service_county_ids' => [$this->dambovita->id, $this->cluj->id, $this->buzau->id, $more[0]]])
            ->assertSessionHasNoErrors();

        $this->assertCount(4, Listing::sole()->servedCounties);
    }

    public function test_the_home_county_is_never_stored_as_an_extra_one(): void
    {
        $this->onPlan('standard');

        $this->create(['service_county_ids' => [$this->prahova->id, $this->dambovita->id]])->assertSessionHasNoErrors();

        $this->assertSame([$this->dambovita->id], Listing::sole()->servedCounties()->pluck('counties.id')->all());
    }

    public function test_the_whole_country_needs_a_plan_without_a_county_limit(): void
    {
        $this->onPlan('standard');
        $this->create(['serves_nationwide' => true])->assertSessionHasErrors('serves_nationwide');
        $this->assertSame(0, Listing::count());

        $this->onPlan('premium');
        $this->create(['serves_nationwide' => true, 'service_county_ids' => [$this->cluj->id]])->assertSessionHasNoErrors();

        $listing = Listing::sole();
        $this->assertTrue($listing->serves_nationwide);
        // Everywhere already covers them.
        $this->assertCount(0, $listing->servedCounties);
    }

    public function test_updating_replaces_the_extra_counties_and_can_switch_them_off(): void
    {
        $this->onPlan('standard');
        $listing = $this->draft(['county_id' => $this->prahova->id]);
        $listing->servedCounties()->attach($this->cluj);

        $this->update($listing, 'save', ['service_county_ids' => [$this->dambovita->id]])->assertSessionHasNoErrors();
        $this->assertSame([$this->dambovita->id], $listing->servedCounties()->pluck('counties.id')->all());

        $this->update($listing, 'save', ['service_county_ids' => []])->assertSessionHasNoErrors();
        $this->assertCount(0, $listing->servedCounties()->get());
    }

    public function test_a_listing_cannot_be_submitted_without_county_and_locality(): void
    {
        $listing = $this->draft();

        $this->update($listing, 'submit', ['county_id' => null, 'locality_id' => null])->assertSessionHasErrors(['county_id', 'locality_id']);
        $this->update($listing, 'submit', ['locality_id' => null])->assertSessionHasErrors('locality_id');
        $this->assertSame('draft', $listing->fresh()->status);

        $this->update($listing, 'submit')->assertSessionHasNoErrors();
        $this->assertSame('pending_review', $listing->fresh()->status);
    }

    public function test_a_draft_can_be_saved_without_a_place_but_a_live_listing_keeps_its_county(): void
    {
        $draft = $this->draft();
        $this->update($draft, 'save', ['county_id' => null, 'locality_id' => null])->assertSessionHasNoErrors();

        $live = $this->draft(['status' => 'published', 'published_at' => now(), 'county_id' => $this->prahova->id]);
        $this->update($live, 'save', ['county_id' => null, 'locality_id' => null])->assertSessionHasErrors('county_id');
        $this->assertSame($this->prahova->id, $live->fresh()->county_id);
    }

    public function test_the_locality_must_belong_to_the_chosen_county(): void
    {
        $listing = $this->draft();

        $this->update($listing, 'save', ['county_id' => $this->cluj->id, 'locality_id' => $this->ploiesti->id])->assertSessionHasErrors('locality_id');
    }

    public function test_the_edit_page_reads_the_service_area_and_the_plan_limit(): void
    {
        $this->onPlan('standard');
        $listing = $this->draft(['county_id' => $this->prahova->id, 'serves_nationwide' => false]);
        $listing->servedCounties()->attach($this->cluj);

        $this->actingAs($this->user)->get(route('provider.listings.edit', $listing))
            ->assertInertia(fn ($page) => $page
                ->where('listing.service_county_ids', [$this->cluj->id])
                ->where('listing.serves_nationwide', false)
                ->where('serviceArea.max', 5)
                ->where('serviceArea.plan_name', 'Standard'));

        $this->actingAs($this->user)->get(route('provider.listings.create'))
            ->assertInertia(fn ($page) => $page->where('serviceArea.max', 5));
    }

    public function test_duplicating_copies_the_service_area(): void
    {
        $this->onPlan('premium');
        $listing = $this->draft(['county_id' => $this->prahova->id, 'serves_nationwide' => true]);
        $listing->servedCounties()->attach($this->cluj);

        $this->actingAs($this->user)->post(route('provider.listings.duplicate', $listing))->assertSessionHasNoErrors();

        $copy = Listing::where('id', '!=', $listing->id)->sole();
        $this->assertTrue($copy->serves_nationwide);
        $this->assertSame([$this->cluj->id], $copy->servedCounties()->pluck('counties.id')->all());
    }
}
