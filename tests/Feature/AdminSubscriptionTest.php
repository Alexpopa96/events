<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Locality;
use App\Models\ProviderProfile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole($role);

        return $user;
    }

    private function provider(): ProviderProfile
    {
        $county = County::create(['name' => 'Cluj']);
        $locality = Locality::create(['county_id' => $county->id, 'name' => 'Cluj-Napoca']);

        return ProviderProfile::create([
            'user_id' => $this->user('furnizor')->id,
            'company_name' => 'Test Company SRL',
            'cui' => '12345678',
            'slug' => 'test-company-srl',
            'county_id' => $county->id,
            'locality_id' => $locality->id,
            'status' => 'active',
        ]);
    }

    private function plan(string $slug): SubscriptionPlan
    {
        return SubscriptionPlan::where('slug', $slug)->firstOrFail();
    }

    private function planPayload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Standard',
            'description' => null,
            'price' => 149,
            'position' => 1,
            'max_listings' => 5,
            'max_photos_per_listing' => null,
            'max_videos_per_listing' => 2,
            'allows_featured_placement' => false,
            'is_active' => true,
            'is_highlighted' => false,
            'features' => ['Până la 5 anunțuri'],
        ];
    }

    public function test_admin_can_open_the_subscription_screens(): void
    {
        $admin = $this->user('admin');
        $provider = $this->provider();
        $provider->subscriptions()->create(['subscription_plan_id' => $this->plan('standard')->id, 'status' => 'active', 'starts_at' => now()]);

        $this->actingAs($admin)->get(route('administration.subscriptions.index', ['search' => 'Test', 'status' => 'active']))->assertOk();
        $this->actingAs($admin)->get(route('administration.subscription-plans.index'))->assertOk();
        $this->actingAs($admin)->get(route('administration.subscription-plans.edit', $this->plan('standard')))->assertOk();
        $this->actingAs($admin)->get(route('administration.providers.show', $provider))->assertOk();
    }

    public function test_subscription_list_counts_and_filters_expiring(): void
    {
        $provider = $this->provider();
        $provider->subscriptions()->create(['subscription_plan_id' => $this->plan('premium')->id, 'status' => 'canceled']);
        $provider->subscriptions()->create(['subscription_plan_id' => $this->plan('standard')->id, 'status' => 'active', 'starts_at' => now()->subDays(27), 'ends_at' => now()->addDays(3)]);

        $this->actingAs($this->user('admin'))
            ->get(route('administration.subscriptions.index', ['status' => 'expiring']))
            ->assertInertia(fn ($page) => $page
                ->has('subscriptions.data', 1)
                ->where('subscriptions.data.0.days_left', 3)
                ->where('subscriptions.data.0.progress', 90)
                ->where('counts.all', 2)
                ->where('counts.canceled', 1)
                ->where('counts.expiring', 1)
                ->where('stats.paying', 1)
                ->where('stats.monthly_value', fn ($value) => (float) $value === 99.0));
    }

    public function test_provider_cannot_reach_admin_subscription_actions(): void
    {
        $provider = $this->provider();

        $this->actingAs($provider->user)->get(route('administration.subscriptions.index'))->assertForbidden();
        $this->actingAs($provider->user)
            ->post(route('administration.subscriptions.store', $provider), ['subscription_plan_id' => $this->plan('premium')->id])
            ->assertForbidden();

        $this->assertSame(0, $provider->subscriptions()->count());
    }

    public function test_admin_can_update_a_plan(): void
    {
        $plan = $this->plan('standard');

        $this->actingAs($this->user('admin'))
            ->put(route('administration.subscription-plans.update', $plan), $this->planPayload())
            ->assertRedirect(route('administration.subscription-plans.index'));

        $plan->refresh();
        $this->assertSame('149.00', $plan->price);
        $this->assertSame(5, $plan->max_listings);
        $this->assertNull($plan->max_photos_per_listing);
    }

    public function test_free_plan_stays_active_and_free(): void
    {
        $plan = $this->plan('gratuit');

        $this->actingAs($this->user('admin'))
            ->put(route('administration.subscription-plans.update', $plan), $this->planPayload(['is_active' => false]));

        $this->assertTrue($plan->fresh()->is_active);
        $this->assertSame('0.00', $plan->fresh()->price);
    }

    public function test_only_one_active_plan_is_recommended(): void
    {
        $admin = $this->user('admin');
        $premium = $this->plan('premium');

        $this->actingAs($admin)->put(route('administration.subscription-plans.update', $premium), $this->planPayload(['name' => 'Premium', 'is_highlighted' => true]));

        $this->assertSame(['premium'], SubscriptionPlan::where('is_highlighted', true)->pluck('slug')->all());

        $this->actingAs($admin)->put(route('administration.subscription-plans.update', $premium), $this->planPayload(['is_highlighted' => true, 'is_active' => false]));

        $this->assertFalse($premium->fresh()->is_highlighted);
    }

    public function test_changing_the_listing_limit_updates_published_listings(): void
    {
        $admin = $this->user('admin');
        $provider = $this->provider();
        $plan = $this->plan('standard');
        $provider->subscriptions()->create(['subscription_plan_id' => $plan->id, 'status' => 'active', 'starts_at' => now()]);

        $category = Category::create(['name' => 'Foto', 'slug' => 'foto']);

        foreach (['unu', 'doi'] as $slug) {
            $provider->listings()->create([
                'category_id' => $category->id,
                'title' => $slug,
                'slug' => $slug,
                'county_id' => $provider->county_id,
                'locality_id' => $provider->locality_id,
                'status' => 'published',
                'published_at' => now(),
            ]);
        }

        $this->actingAs($admin)->put(route('administration.subscription-plans.update', $plan), $this->planPayload(['max_listings' => 1]));
        $this->assertSame(1, $provider->listings()->where('hidden_by_plan', true)->count());

        $this->actingAs($admin)->put(route('administration.subscription-plans.update', $plan), $this->planPayload(['max_listings' => null]));
        $this->assertSame(0, $provider->listings()->where('hidden_by_plan', true)->count());
    }

    public function test_admin_can_assign_extend_and_cancel(): void
    {
        $admin = $this->user('admin');
        $provider = $this->provider();
        $old = $provider->subscriptions()->create(['subscription_plan_id' => $this->plan('standard')->id, 'status' => 'past_due']);

        $this->actingAs($admin)->post(route('administration.subscriptions.store', $provider), [
            'subscription_plan_id' => $this->plan('premium')->id,
            'ends_at' => '',
        ])->assertSessionHasNoErrors();

        $current = $provider->currentSubscription()->first();
        $this->assertSame('canceled', $old->fresh()->status);
        $this->assertSame($this->plan('premium')->id, $current->subscription_plan_id);
        $this->assertNull($current->ends_at);

        $current->update(['reminder_sent_at' => now()]);
        $endsAt = now()->addMonths(3)->format('Y-m-d');
        $this->actingAs($admin)->post(route('administration.subscriptions.extend', $current), ['ends_at' => $endsAt])->assertSessionHasNoErrors();

        $this->assertSame($endsAt, $current->fresh()->ends_at->format('Y-m-d'));
        $this->assertNull($current->fresh()->reminder_sent_at);

        $this->actingAs($admin)->post(route('administration.subscriptions.cancel', $current));
        $this->assertSame('canceled', $current->fresh()->status);

        $this->actingAs($admin)->post(route('administration.subscriptions.extend', $current), ['ends_at' => $endsAt])->assertStatus(422);
    }

    public function test_provider_cannot_choose_an_inactive_plan(): void
    {
        $provider = $this->provider();
        $plan = $this->plan('premium');
        $plan->update(['is_active' => false]);

        $this->actingAs($provider->user)
            ->put(route('provider.subscription.update'), ['subscription_plan_id' => $plan->id])
            ->assertSessionHasErrors('subscription_plan_id');
    }
}
