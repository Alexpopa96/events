<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\ProviderProfile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanPriorityTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SubscriptionPlanSeeder::class);
        $this->category = Category::create(['name' => 'Foto', 'slug' => 'foto', 'is_active' => true]);
    }

    /** A provider with one published listing, on the given plan. */
    private function provider(string $name, ?string $plan = null, array $subscription = [], int $daysAgo = 0): ProviderProfile
    {
        $county = County::firstOrCreate(['name' => 'Cluj']);
        $locality = Locality::firstOrCreate(['county_id' => $county->id, 'name' => 'Cluj-Napoca']);

        $provider = ProviderProfile::create([
            'user_id' => User::factory()->create()->id,
            'company_name' => $name,
            'cui' => (string) random_int(10000000, 99999999),
            'slug' => $name,
            'county_id' => $county->id,
            'locality_id' => $locality->id,
            'status' => 'active',
        ]);

        if ($plan) {
            $provider->subscriptions()->create($subscription + [
                'subscription_plan_id' => SubscriptionPlan::where('slug', $plan)->value('id'),
                'status' => 'active',
                'starts_at' => now()->subMonth(),
            ]);
        }

        $provider->listings()->create([
            'category_id' => $this->category->id,
            'title' => $name,
            'slug' => $name,
            'county_id' => $county->id,
            'locality_id' => $locality->id,
            'status' => 'published',
            'published_at' => now()->subDays($daysAgo),
        ]);

        return $provider;
    }

    public function test_priority_plans_come_first(): void
    {
        $this->provider('premium', 'premium', daysAgo: 10);
        $this->provider('ended', 'premium', ['ends_at' => now()->subDay()], daysAgo: 2);
        $this->provider('free', daysAgo: 1);

        $this->assertSame(['premium', 'free', 'ended'], Listing::query()->orderByPlanPriority()->orderByDesc('published_at')->pluck('slug')->all());
        $this->assertSame('premium', ProviderProfile::query()->orderByPlanPriority()->orderByDesc('id')->value('slug'));
    }

    public function test_suggestions_and_category_pages_disclose_paid_positions(): void
    {
        $this->provider('premium', 'premium');

        $this->assertStringContainsString('Promovat', $this->getJson(route('search.suggest', ['q' => 'premium']))->assertOk()->content());
        $this->get(route('categories.show', $this->category->slug))->assertInertia(fn ($page) => $page->where('listings.data.0.is_promoted', true));
    }

    public function test_default_search_order_uses_priority_but_chosen_sorts_do_not(): void
    {
        $this->provider('premium', 'premium', daysAgo: 10);
        $this->provider('free', daysAgo: 1);

        $this->get(route('listings.index'))->assertInertia(fn ($page) => $page
            ->where('listings.data.0.slug', 'premium')
            ->where('listings.data.0.is_promoted', true)
            ->where('listings.data.1.is_promoted', false));
        $this->get(route('providers.index'))->assertInertia(fn ($page) => $page->where('providers.data.0.slug', 'premium'));
        $this->get(route('providers.index', ['sort' => 'recommended']))->assertOk();
        $this->get(route('providers.index', ['sort' => 'newest']))->assertOk();

        Listing::where('slug', 'premium')->update(['price_from' => 500, 'price_type' => 'fixed']);
        Listing::where('slug', 'free')->update(['price_from' => 100, 'price_type' => 'fixed']);

        $this->get(route('listings.index', ['sort' => 'price_asc']))->assertInertia(fn ($page) => $page
            ->where('listings.data.0.slug', 'free')
            ->where('listings.data.1.is_promoted', false));
    }
}
