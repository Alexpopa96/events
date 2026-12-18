<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\ProviderSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SubscriptionExpired;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SubscriptionExpiryTest extends TestCase
{
    use RefreshDatabase;

    private ProviderProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests pay through the simulated payment page, which only exists outside production.
        config(['billing.mode' => 'simulated']);

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
        Notification::fake();

        $user = User::factory()->create(['status' => true]);
        $user->assignRole('furnizor');

        $this->profile = ProviderProfile::create([
            'user_id' => $user->id,
            'company_name' => 'Foto SRL',
            'slug' => 'foto-srl',
            'status' => 'active',
        ]);
    }

    private function subscribe(string $plan, $endsAt): ProviderSubscription
    {
        return $this->profile->subscriptions()->create([
            'subscription_plan_id' => SubscriptionPlan::where('slug', $plan)->value('id'),
            'status' => 'active',
            'starts_at' => now()->subMonth(),
            'ends_at' => $endsAt,
        ]);
    }

    private function listing(string $status, string $slug): Listing
    {
        return $this->profile->listings()->create([
            'category_id' => Category::firstOrCreate(['slug' => 'fotografie'], ['name' => 'Fotografie'])->id,
            'title' => $slug,
            'slug' => $slug,
            'price_type' => 'on_request',
            'deposit_type' => 'none',
            'status' => $status,
        ]);
    }

    public function test_an_ended_subscription_stops_granting_its_limits_right_away(): void
    {
        $this->subscribe('premium', now()->subMinute());

        $this->assertNull($this->profile->fresh()->currentSubscription);
        $this->assertSame('gratuit', $this->profile->fresh()->activePlan()->slug);
    }

    public function test_the_command_expires_ended_subscriptions_and_notifies_once(): void
    {
        $subscription = $this->subscribe('standard', now()->subHour());

        $this->artisan('subscriptions:expire')->assertSuccessful();
        $this->artisan('subscriptions:expire')->assertSuccessful();

        $this->assertSame('expired', $subscription->fresh()->status);
        Notification::assertSentToTimes($this->profile->user, SubscriptionExpired::class, 1);
    }

    public function test_running_subscriptions_are_left_alone(): void
    {
        $subscription = $this->subscribe('standard', now()->addDay());

        $this->artisan('subscriptions:expire');

        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertSame('standard', $this->profile->fresh()->activePlan()->slug);
        Notification::assertNothingSent();
    }

    public function test_choosing_the_free_plan_has_no_end_date(): void
    {
        $this->actingAs($this->profile->user)->put(route('provider.subscription.update'), [
            'subscription_plan_id' => SubscriptionPlan::where('slug', 'gratuit')->value('id'),
        ]);

        $this->assertNull($this->profile->fresh()->currentSubscription->ends_at);
    }

    /** The place the listing form always sends; a listing sent for review needs it. */
    private function place(): array
    {
        $county = \App\Models\County::firstOrCreate(['name' => 'Prahova']);

        return [
            'county_id' => $county->id,
            'locality_id' => \App\Models\Locality::firstOrCreate(['county_id' => $county->id, 'name' => 'Ploiesti'])->id,
        ];
    }

    public function test_drafts_cannot_be_submitted_past_the_plan_limit(): void
    {
        $this->subscribe('premium', now()->subDay());
        $this->listing('published', 'primul');
        $draft = $this->listing('draft', 'al-doilea');

        $this->actingAs($this->profile->user)->put(route('provider.listings.update', $draft), [
            'title' => $draft->title,
            'category_id' => $draft->category_id,
            'price_type' => 'on_request',
            'deposit_type' => 'none',
            ...$this->place(),
            'action' => 'submit',
        ])->assertSessionHas('error');

        $this->assertSame('draft', $draft->fresh()->status);
    }

    private function publish(string $slug, int $daysAgo): Listing
    {
        $listing = $this->listing('published', $slug);
        $listing->update(['published_at' => now()->subDays($daysAgo)]);

        return $listing;
    }

    public function test_listings_over_the_limit_are_hidden_on_expiry_and_return_on_renewal(): void
    {
        $subscription = $this->subscribe('premium', now()->addDay());
        $oldest = $this->publish('vechi', 10);
        $newer = $this->publish('nou', 2);

        $this->get(route('listings.show', $newer->slug))->assertOk();

        $this->travel(2)->days();
        $this->artisan('subscriptions:expire');

        $this->assertSame('expired', $subscription->fresh()->status);
        $this->assertSame(['vechi'], Listing::publiclyVisible()->pluck('slug')->all());
        $this->assertSame('published', $newer->fresh()->status);
        $this->get(route('listings.show', $newer->slug))->assertNotFound();

        $this->actingAs($this->profile->user)
            ->post(route('provider.subscription.pay', SubscriptionPlan::where('slug', 'premium')->firstOrFail()));

        $this->assertSame(2, Listing::publiclyVisible()->count());
    }

    public function test_removing_the_visible_listing_brings_the_next_one_back(): void
    {
        $oldest = $this->publish('vechi', 10);
        $newer = $this->publish('nou', 2);

        $this->assertTrue($newer->fresh()->hidden_by_plan);

        $oldest->delete();

        $this->assertFalse($newer->fresh()->hidden_by_plan);
    }

    public function test_the_provider_chooses_which_listing_stays_active(): void
    {
        $oldest = $this->publish('vechi', 10);
        $newer = $this->publish('nou', 2);

        $this->actingAs($this->profile->user)
            ->post(route('provider.listings.activate', $newer))
            ->assertSessionHas('success');

        $this->assertSame(['nou'], Listing::publiclyVisible()->pluck('slug')->all());

        // The choice survives the hourly sync, and can be swapped back.
        $this->artisan('subscriptions:expire');
        $this->assertTrue($oldest->fresh()->hidden_by_plan);

        $this->travel(1)->minutes();
        $this->actingAs($this->profile->user)->post(route('provider.listings.activate', $oldest));
        $this->assertSame(['vechi'], Listing::publiclyVisible()->pluck('slug')->all());
    }

    public function test_only_a_hidden_listing_of_your_own_can_be_activated(): void
    {
        $visible = $this->publish('vechi', 10);

        $this->actingAs($this->profile->user)
            ->post(route('provider.listings.activate', $visible))
            ->assertStatus(409);
    }
}
