<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PlanRequest;
use App\Models\ProviderProfile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class YearlyPlanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ProviderProfile $profile;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);

        $this->user = User::factory()->create(['status' => true]);
        $this->user->assignRole('furnizor');
        $this->profile = ProviderProfile::create(['user_id' => $this->user->id, 'company_name' => 'Foto SRL', 'cui' => '12345678', 'slug' => 'foto-srl', 'status' => 'active']);

        $this->admin = User::factory()->create(['status' => true]);
        $this->admin->assignRole('admin');
    }

    private function plan(string $slug): SubscriptionPlan
    {
        return SubscriptionPlan::where('slug', $slug)->firstOrFail();
    }

    private function pay(string $slug, ?string $period = null)
    {
        return $this->actingAs($this->user)->post(route('provider.subscription.pay', $this->plan($slug)), array_filter(['period' => $period]));
    }

    public function test_a_plan_prices_each_period_and_shows_what_the_year_saves(): void
    {
        $standard = $this->plan('standard');

        $this->assertTrue($standard->hasYearly());
        $this->assertSame(99.0, $standard->priceFor('monthly'));
        $this->assertSame(990.0, $standard->priceFor('yearly'));
        // 990 against 12 × 99 = 1188: two months free.
        $this->assertSame(17, $standard->yearlySavingsPercent());

        $free = $this->plan('gratuit');
        $this->assertFalse($free->hasYearly());
        $this->assertNull($free->yearlySavingsPercent());

        // Without a yearly price the one price applies, as it did for plans set up as yearly before.
        $standard->update(['yearly_price' => null]);
        $this->assertFalse($standard->fresh()->hasYearly());
        $this->assertSame(99.0, $standard->fresh()->priceFor('yearly'));
        $this->assertNull($standard->fresh()->toPublicArray()['yearly_price']);
    }

    public function test_the_checkout_prices_the_period_asked_for(): void
    {
        $standard = $this->plan('standard');

        $this->actingAs($this->user)->get(route('provider.subscription.checkout', [$standard, 'perioada' => 'anual']))
            ->assertInertia(fn ($page) => $page
                ->where('plan.price', 990)
                ->where('plan.billing_period', 'yearly')
                // 21% VAT included: 990 × 21 / 121.
                ->where('vat.amount', 171.82));

        $this->actingAs($this->user)->get(route('provider.subscription.checkout', $standard))
            ->assertInertia(fn ($page) => $page->where('plan.price', 99)->where('plan.billing_period', 'monthly'));

        // A plan not sold by the year falls back to the month rather than charging a made-up price.
        $standard->update(['yearly_price' => null]);
        $this->actingAs($this->user)->get(route('provider.subscription.checkout', [$standard, 'perioada' => 'anual']))
            ->assertInertia(fn ($page) => $page->where('plan.price', 99)->where('plan.billing_period', 'monthly'));
    }

    public function test_a_yearly_request_is_priced_for_the_year_and_replaces_a_monthly_one(): void
    {
        $this->pay('premium', 'monthly');
        $monthly = PlanRequest::sole();
        $this->assertSame('249.00', $monthly->amount);
        $this->assertSame('monthly', $monthly->billing_period);

        $this->pay('premium', 'yearly');
        $this->assertSame(PlanRequest::CANCELED, $monthly->fresh()->status);

        $yearly = PlanRequest::pending()->sole();
        $this->assertSame('2490.00', $yearly->amount);
        $this->assertSame('yearly', $yearly->billing_period);

        // Asking for the same period again keeps the reference.
        $this->pay('premium', 'yearly');
        $this->assertSame($yearly->reference, PlanRequest::pending()->sole()->reference);
    }

    public function test_the_year_cannot_be_bought_for_a_plan_that_is_not_sold_that_way(): void
    {
        $this->plan('standard')->update(['yearly_price' => null]);

        $this->pay('standard', 'yearly')->assertStatus(422);
        $this->pay('standard', 'weekly')->assertSessionHasErrors('period');
        $this->assertSame(0, PlanRequest::count());
    }

    public function test_confirming_a_yearly_request_runs_a_year_and_invoices_the_year(): void
    {
        $this->pay('premium', 'yearly');
        $request = PlanRequest::sole();

        $this->actingAs($this->admin)->post(route('administration.plan-requests.confirm', $request))->assertSessionHas('success');

        $subscription = $this->profile->fresh()->currentSubscription;
        $this->assertSame('yearly', $subscription->billing_period);
        $this->assertEqualsWithDelta(365, now()->diffInDays($subscription->ends_at), 1);

        $invoice = Invoice::sole();
        $this->assertSame('2490.00', $invoice->amount);
        $this->assertEqualsWithDelta(365, $invoice->period_start->diffInDays($invoice->period_end), 1);
    }

    public function test_a_monthly_subscription_still_runs_a_month_and_invoices_the_month(): void
    {
        $this->pay('premium', 'monthly');
        $this->actingAs($this->admin)->post(route('administration.plan-requests.confirm', PlanRequest::sole()));

        $subscription = $this->profile->fresh()->currentSubscription;
        $this->assertSame('monthly', $subscription->billing_period);
        $this->assertEqualsWithDelta(30, now()->diffInDays($subscription->ends_at), 2);
        $this->assertSame('249.00', Invoice::sole()->amount);
    }

    public function test_switching_period_on_the_same_plan_is_a_change_but_the_same_period_is_not(): void
    {
        $premium = $this->plan('premium');

        $this->assertTrue($this->profile->switchToPlan($premium, 'monthly'));
        $this->assertFalse($this->profile->switchToPlan($premium, 'monthly'));
        $this->assertTrue($this->profile->switchToPlan($premium, 'yearly'));
        $this->assertFalse($this->profile->switchToPlan($premium, 'yearly'));

        $this->assertSame('yearly', $this->profile->fresh()->currentSubscription->billing_period);
        $this->assertSame(2, Invoice::count());

        // The free plan has no period to speak of.
        $this->assertTrue($this->profile->switchToPlan($this->plan('gratuit'), 'yearly'));
        $this->assertSame('monthly', $this->profile->fresh()->currentSubscription->billing_period);
    }

    public function test_the_plan_running_for_a_period_is_not_requested_again_for_that_period(): void
    {
        $this->profile->switchToPlan($this->plan('premium'), 'yearly');

        $this->pay('premium', 'yearly')->assertRedirect();
        $this->assertSame(0, PlanRequest::count());

        $this->pay('premium', 'monthly')->assertRedirect();
        $this->assertSame(1, PlanRequest::count());

        $this->actingAs($this->user)->get(route('provider.subscription.checkout', [$this->plan('premium'), 'perioada' => 'anual']))
            ->assertRedirect(route('provider.subscription.index'));
    }

    public function test_simulated_payment_starts_the_year_at_once(): void
    {
        config(['billing.mode' => 'simulated']);

        $this->pay('standard', 'yearly')->assertSessionHas('success');

        $this->assertSame('yearly', $this->profile->fresh()->currentSubscription->billing_period);
        $this->assertSame('990.00', Invoice::sole()->amount);
    }

    public function test_the_provider_page_lists_the_yearly_prices_and_the_current_period(): void
    {
        $this->profile->switchToPlan($this->plan('standard'), 'yearly');

        $this->actingAs($this->user)->get(route('provider.subscription.index'))
            ->assertInertia(fn ($page) => $page
                ->where('subscription.billing_period', 'yearly')
                // JSON has no 990.0, so the price comes back as the integer 990.
                ->where('plans', fn ($plans) => collect($plans)->firstWhere('name', 'Standard')['yearly_price'] == 990
                    && collect($plans)->firstWhere('name', 'Standard')['yearly_savings_percent'] === 17
                    && collect($plans)->firstWhere('name', 'Gratuit')['yearly_price'] === null));
    }

    public function test_the_admin_sets_the_yearly_price_and_the_county_limit_of_a_plan(): void
    {
        $standard = $this->plan('standard');
        $payload = fn (array $overrides = []) => $overrides + [
            'name' => $standard->name,
            'description' => $standard->description,
            'price' => 99,
            'yearly_price' => 900,
            'max_listings' => 3,
            'max_photos_per_listing' => 20,
            'max_videos_per_listing' => 2,
            'max_service_counties' => 8,
            'allows_featured_placement' => false,
            'features' => ['Trei anunțuri'],
            'position' => 1,
            'is_active' => true,
            'is_highlighted' => false,
        ];
        $update = fn (array $overrides = []) => $this->actingAs($this->admin)->put(route('administration.subscription-plans.update', $standard), $payload($overrides));

        $update()->assertSessionHasNoErrors();
        $this->assertSame('900.00', $standard->fresh()->yearly_price);
        $this->assertSame(8, $standard->fresh()->max_service_counties);

        // A year dearer than twelve months makes no sense.
        $update(['yearly_price' => 1188])->assertSessionHasErrors('yearly_price');
        $update(['yearly_price' => 0])->assertSessionHasErrors('yearly_price');

        $update(['yearly_price' => null, 'max_service_counties' => null])->assertSessionHasNoErrors();
        $this->assertNull($standard->fresh()->yearly_price);
        $this->assertNull($standard->fresh()->max_service_counties);
    }

    public function test_the_free_plan_never_gets_a_yearly_price(): void
    {
        $free = $this->plan('gratuit');

        $this->actingAs($this->admin)->put(route('administration.subscription-plans.update', $free), [
            'name' => 'Gratuit', 'description' => '', 'price' => 0, 'yearly_price' => 100, 'max_listings' => 1,
            'max_photos_per_listing' => 5, 'max_videos_per_listing' => 0, 'max_service_counties' => 1,
            'allows_featured_placement' => false, 'features' => ['Un anunț'], 'position' => 0, 'is_active' => true, 'is_highlighted' => false,
        ]);

        $this->assertNull($free->fresh()->yearly_price);
    }

    public function test_the_admin_value_counts_a_twelfth_of_a_yearly_subscription(): void
    {
        $this->profile->switchToPlan($this->plan('premium'), 'yearly');

        $other = User::factory()->create(['status' => true]);
        $other->assignRole('furnizor');
        ProviderProfile::create(['user_id' => $other->id, 'company_name' => 'Alt SRL', 'cui' => '87654321', 'slug' => 'alt-srl', 'status' => 'active'])
            ->switchToPlan($this->plan('standard'), 'monthly');

        // 2490 / 12 = 207.5, plus 99.
        $this->actingAs($this->admin)->get(route('administration.subscriptions.index'))
            ->assertInertia(fn ($page) => $page->where('stats.monthly_value', 306.5)
                ->where('subscriptions.data', fn ($rows) => collect($rows)->pluck('price', 'billing_period')->all() == ['yearly' => 2490, 'monthly' => 99]));
    }
}
