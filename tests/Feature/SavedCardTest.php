<?php

namespace Tests\Feature;

use App\Models\County;
use App\Models\Invoice;
use App\Models\ProviderProfile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\SubscriptionRenewalFailed;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SavedCardTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ProviderProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        config(['billing.mode' => 'simulated']);
        Notification::fake();
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $county = County::create(['name' => 'Cluj']);
        $this->user = User::factory()->create(['status' => true]);
        $this->user->assignRole('furnizor');
        $this->profile = ProviderProfile::create([
            'user_id' => $this->user->id, 'company_name' => 'Foto', 'cui' => '123456', 'slug' => 'foto',
            'county_id' => $county->id, 'status' => 'active',
        ]);

        $plan = SubscriptionPlan::create(['name' => 'Pro', 'slug' => 'pro', 'price' => 99, 'currency' => 'RON', 'billing_period' => 'monthly', 'is_active' => true]);
        $this->profile->switchToPlan($plan);
        $this->actingAs($this->user);
    }

    public function test_a_saved_card_pays_the_next_period_once(): void
    {
        $this->post(route('provider.subscription.card.store'), ['card' => 'visa'])->assertSessionHasNoErrors();
        $this->travel(1)->months();
        $this->travel(-12)->hours();

        $this->artisan('subscriptions:renew')->assertSuccessful();
        $this->artisan('subscriptions:renew')->assertSuccessful();

        $this->assertSame(2, Invoice::count());
        $this->assertTrue($this->profile->currentSubscription()->first()->ends_at->gt(now()->addWeeks(3)));
    }

    public function test_a_declined_card_warns_once_and_charges_nothing(): void
    {
        $this->post(route('provider.subscription.card.store'), ['card' => 'declined']);

        $this->post(route('provider.subscription.card.renew'))->assertSessionHasErrors('card');
        $this->post(route('provider.subscription.card.renew'))->assertSessionHasErrors('card');

        $this->assertSame(1, Invoice::count());
        $this->assertSame('past_due', $this->profile->currentSubscription()->first()->status);
        Notification::assertSentToTimes($this->user, SubscriptionRenewalFailed::class, 1);
    }

    public function test_nothing_renews_when_automatic_renewal_is_off(): void
    {
        $this->post(route('provider.subscription.card.store'), ['card' => 'visa']);
        $this->patch(route('provider.subscription.card.update'), ['auto_renew' => false]);

        $this->post(route('provider.subscription.card.renew'))->assertSessionHasErrors('card');
        $this->assertSame(1, Invoice::count());
    }

    public function test_checkout_refuses_a_saved_card_that_declines(): void
    {
        $premium = SubscriptionPlan::create(['name' => 'Premium', 'slug' => 'premium', 'price' => 199, 'currency' => 'RON', 'billing_period' => 'monthly', 'is_active' => true]);
        $this->post(route('provider.subscription.card.store'), ['card' => 'declined']);

        $this->get(route('provider.subscription.checkout', $premium))
            ->assertInertia(fn ($page) => $page->where('savedCard.last4', '0002')->where('prices.yearly', null));
        $this->post(route('provider.subscription.pay', $premium), ['saved_card' => true])->assertSessionHasErrors('card');
        $this->assertSame(1, Invoice::count());

        $this->post(route('provider.subscription.pay', $premium), ['saved_card' => false])->assertSessionHasNoErrors();
        $this->assertSame(2, Invoice::count());
    }

    public function test_cards_do_not_exist_outside_simulated_payments(): void
    {
        config(['billing.mode' => 'manual']);

        $this->post(route('provider.subscription.card.store'), ['card' => 'visa'])->assertNotFound();
    }
}
