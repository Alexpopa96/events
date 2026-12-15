<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PlanRequest;
use App\Models\ProviderProfile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\NewPlanRequest;
use App\Notifications\PlanActivated;
use App\Notifications\PlanRequestRejected;
use App\Support\Billing;
use App\Support\InvoiceSettings;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PlanRequestTest extends TestCase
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

    private function pay(string $slug)
    {
        return $this->actingAs($this->user)->post(route('provider.subscription.pay', $this->plan($slug)));
    }

    public function test_the_default_mode_is_a_bank_transfer(): void
    {
        $this->assertSame('manual', config('billing.mode'));
        $this->assertSame(Billing::MANUAL, Billing::mode());
    }

    public function test_paying_asks_for_the_plan_and_does_not_start_it(): void
    {
        Notification::fake();

        $this->pay('premium')->assertRedirect(route('provider.subscription.index'))->assertSessionHas('success');

        $request = PlanRequest::sole();
        $this->assertSame(PlanRequest::PENDING, $request->status);
        $this->assertSame($this->profile->id, $request->provider_profile_id);
        $this->assertSame('249.00', $request->amount);
        $this->assertSame('ABO-'.str_pad((string) $request->id, 5, '0', STR_PAD_LEFT), $request->reference);

        // Nothing started: no subscription, no invoice, still on the free plan.
        $this->assertSame(0, $this->profile->subscriptions()->count());
        $this->assertSame(0, Invoice::count());
        $this->assertSame('gratuit', $this->profile->fresh()->activePlan()->slug);

        Notification::assertSentTo($this->admin, NewPlanRequest::class);
    }

    public function test_simulated_payment_is_never_honoured_in_production(): void
    {
        config(['billing.mode' => 'simulated']);
        $this->assertSame('simulated', Billing::mode());

        $this->app['env'] = 'production';
        $this->assertSame('manual', Billing::mode());

        // Outside the testing environment CSRF is enforced, so the request carries a real token.
        $this->actingAs($this->user)->withSession(['_token' => 'token'])
            ->post(route('provider.subscription.pay', $this->plan('premium')), ['_token' => 'token'])
            ->assertRedirect();

        $this->assertSame(0, $this->profile->subscriptions()->count());
        $this->assertSame(1, PlanRequest::count());
    }

    public function test_asking_again_keeps_one_request_and_a_different_plan_replaces_it(): void
    {
        Notification::fake();

        $this->pay('premium');
        $first = PlanRequest::sole();
        $this->pay('premium');
        $this->assertSame($first->reference, PlanRequest::sole()->reference);
        Notification::assertSentToTimes($this->admin, NewPlanRequest::class, 1);

        $this->pay('standard');
        $this->assertSame(1, PlanRequest::pending()->count());
        $this->assertSame(PlanRequest::CANCELED, $first->fresh()->status);
        $this->assertSame($this->plan('standard')->id, PlanRequest::pending()->sole()->subscription_plan_id);
    }

    public function test_a_plan_already_running_is_not_requested_again(): void
    {
        $this->profile->subscriptions()->create(['subscription_plan_id' => $this->plan('premium')->id, 'status' => 'active', 'starts_at' => now()]);

        $this->pay('premium')->assertRedirect();

        $this->assertSame(0, PlanRequest::count());
    }

    public function test_the_free_plan_cannot_be_paid_for(): void
    {
        $this->pay('gratuit')->assertNotFound();
    }

    public function test_the_provider_can_withdraw_a_pending_request_but_not_someone_elses(): void
    {
        $this->pay('premium');
        $request = PlanRequest::sole();

        $other = User::factory()->create(['status' => true]);
        $other->assignRole('furnizor');
        ProviderProfile::create(['user_id' => $other->id, 'company_name' => 'Alt SRL', 'slug' => 'alt-srl', 'status' => 'active']);

        $this->actingAs($other)->delete(route('provider.subscription.request.cancel', $request))->assertForbidden();

        $this->actingAs($this->user)->delete(route('provider.subscription.request.cancel', $request))->assertRedirect();
        $this->assertSame(PlanRequest::CANCELED, $request->fresh()->status);
        $this->actingAs($this->user)->delete(route('provider.subscription.request.cancel', $request))->assertStatus(409);
    }

    public function test_the_pages_show_the_bank_details_and_the_pending_request(): void
    {
        InvoiceSettings::save(['name' => 'EventsHub SRL', 'bank' => 'Banca Test', 'iban' => 'RO49AAAA1B31007593840000']);
        $this->pay('premium');

        $this->actingAs($this->user)->get(route('provider.subscription.index'))
            ->assertInertia(fn ($page) => $page
                ->where('pendingRequest.plan_name', 'Premium')
                ->where('pendingRequest.amount', 249)
                ->where('bank.iban', 'RO49AAAA1B31007593840000')
                ->where('bank.name', 'EventsHub SRL'));

        $this->actingAs($this->user)->get(route('provider.subscription.checkout', $this->plan('premium')))
            ->assertInertia(fn ($page) => $page
                ->where('billing.mode', 'manual')
                ->where('billing.bank.bank', 'Banca Test')
                ->where('pendingRequest.reference', PlanRequest::sole()->reference));

        $this->actingAs($this->user)->get(route('provider.subscription.checkout', $this->plan('standard')))
            ->assertInertia(fn ($page) => $page->where('pendingRequest', null));
    }

    public function test_confirming_the_transfer_starts_the_plan_and_issues_the_invoice(): void
    {
        $this->pay('premium');
        Notification::fake();

        $request = PlanRequest::sole();
        $this->actingAs($this->admin)->post(route('administration.plan-requests.confirm', $request))->assertSessionHas('success');

        $this->assertSame(PlanRequest::CONFIRMED, $request->fresh()->status);
        $this->assertSame($this->admin->id, $request->fresh()->decided_by);
        $this->assertSame('premium', $this->profile->fresh()->activePlan()->slug);
        $this->assertSame(1, Invoice::count());
        $this->assertSame('paid', Invoice::sole()->status);
        Notification::assertSentTo($this->user, PlanActivated::class);

        // A second click changes nothing.
        $this->actingAs($this->admin)->post(route('administration.plan-requests.confirm', $request))->assertSessionHas('error');
        $this->assertSame(1, Invoice::count());
        $this->assertSame(1, $this->profile->subscriptions()->count());
    }

    public function test_rejecting_keeps_the_provider_on_their_plan_and_says_why(): void
    {
        $this->pay('premium');
        Notification::fake();
        $request = PlanRequest::sole();

        $this->actingAs($this->admin)->post(route('administration.plan-requests.reject', $request), ['note' => 'Nu am văzut transferul.'])->assertSessionHas('success');

        $this->assertSame(PlanRequest::REJECTED, $request->fresh()->status);
        $this->assertSame('Nu am văzut transferul.', $request->fresh()->note);
        $this->assertSame(0, $this->profile->subscriptions()->count());
        Notification::assertSentTo($this->user, PlanRequestRejected::class);

        $this->actingAs($this->admin)->post(route('administration.plan-requests.reject', $request))->assertStatus(409);
    }

    public function test_only_staff_who_manage_subscriptions_can_decide_and_see_the_requests(): void
    {
        $this->pay('premium');
        $request = PlanRequest::sole();

        $this->actingAs($this->user)->post(route('administration.plan-requests.confirm', $request))->assertForbidden();
        $this->assertSame(PlanRequest::PENDING, $request->fresh()->status);

        $this->actingAs($this->admin)->get(route('administration.subscriptions.index'))
            ->assertInertia(fn ($page) => $page
                ->has('planRequests', 1)
                ->where('planRequests.0.reference', $request->reference)
                ->where('planRequests.0.provider.company_name', 'Foto SRL'));
    }
}
