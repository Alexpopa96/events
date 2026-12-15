<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\ProviderProfile;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Support\InvoiceSettings;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests pay through the simulated payment page, which only exists outside production.
        config(['billing.mode' => 'simulated']);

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
        return ProviderProfile::create([
            'user_id' => $this->user('furnizor')->id,
            'company_name' => 'Test Company SRL',
            'slug' => 'test-company-srl',
            'status' => 'active',
        ]);
    }

    private function choose(ProviderProfile $provider, SubscriptionPlan $plan): void
    {
        $this->actingAs($provider->user->fresh())
            ->{$plan->isFree() ? 'put' : 'post'}(
                $plan->isFree() ? route('provider.subscription.update') : route('provider.subscription.pay', $plan),
                ['subscription_plan_id' => $plan->id],
            )
            ->assertRedirect(route('provider.subscription.index'));
    }

    public function test_paying_for_a_plan_issues_one_numbered_invoice(): void
    {
        $provider = $this->provider();
        [$first, $second] = SubscriptionPlan::where('price', '>', 0)->orderBy('position')->take(2)->get();

        $this->choose($provider, $first);
        $this->choose($provider, $first);
        $this->choose($provider, $second);

        $prefix = 'INV-'.now()->year.'-';
        $this->assertSame([$prefix.'0001', $prefix.'0002'], Invoice::orderBy('id')->pluck('number')->all());
        $this->assertSame(['paid', 'paid'], Invoice::pluck('status')->all());
        $this->assertEquals($first->price, Invoice::orderBy('id')->first()->amount);
    }

    public function test_vat_is_split_out_of_the_paid_amount_and_frozen_on_the_invoice(): void
    {
        InvoiceSettings::save(['vat_rate' => 21]);
        $provider = $this->provider();

        $invoice = Invoice::create(['provider_profile_id' => $provider->id, 'number' => 'T-1', 'amount' => 121]);
        InvoiceSettings::save(['vat_rate' => 9]);

        $this->assertSame(100.0, $invoice->fresh()->netAmount());
        $this->assertSame(21.0, $invoice->fresh()->vatAmount());

        $this->actingAs($provider->user)->get(route('provider.invoices.show', $invoice))
            ->assertOk()
            ->assertSeeInOrder(['Total fără TVA', '100,00', 'TVA 21%', '21,00', 'Total de plată', '121,00']);
    }

    public function test_admin_edits_the_invoice_settings_used_by_new_invoices(): void
    {
        $provider = $this->provider();
        $payload = [
            ...InvoiceSettings::all(),
            'name' => 'Firma Mea SRL',
            'iban' => 'RO49 AAAA 1B31 0075 9384 0000',
            'series' => 'FM',
            'vat_rate' => 0,
        ];

        $this->actingAs($provider->user)->put(route('administration.settings.update'), $payload)->assertForbidden();

        $admin = $this->user('admin');
        $this->actingAs($admin)->put(route('administration.settings.update'), $payload)->assertSessionHasNoErrors();
        $this->actingAs($admin)->get(route('administration.settings.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Administration/Settings/Edit')
                ->where('invoice.name', 'Firma Mea SRL')
                ->where('invoice.vat_rate', 0));

        $this->choose($provider, SubscriptionPlan::where('price', '>', 0)->firstOrFail());
        $invoice = Invoice::sole();

        $this->assertSame('FM-'.now()->year.'-0001', $invoice->number);
        $this->assertSame(0.0, $invoice->vatAmount());
        $this->actingAs($admin)->get(route('administration.invoices.show', $invoice))->assertSee('Firma Mea SRL');
    }

    public function test_issuer_and_client_data_are_frozen_on_the_invoice(): void
    {
        InvoiceSettings::save(['name' => 'Emitent Vechi SRL']);
        $provider = $this->provider();
        $this->choose($provider, SubscriptionPlan::where('price', '>', 0)->firstOrFail());

        InvoiceSettings::save(['name' => 'Emitent Nou SRL']);
        $provider->update(['company_name' => 'Client Redenumit SRL']);

        $this->actingAs($provider->user->fresh())->get(route('provider.invoices.show', Invoice::sole()))
            ->assertOk()
            ->assertSee(['Emitent Vechi SRL', 'Test Company SRL'])
            ->assertDontSee(['Emitent Nou SRL', 'Client Redenumit SRL']);
    }

    public function test_plan_and_period_are_frozen_on_the_invoice(): void
    {
        $provider = $this->provider();
        $plan = SubscriptionPlan::where('price', '>', 0)->firstOrFail();
        $this->choose($provider, $plan);

        $period = now()->format('d.m.Y').' – '.now()->addMonth()->format('d.m.Y');
        $name = $plan->name;
        $plan->update(['name' => 'Plan Redenumit']);
        $provider->subscriptions()->latest('id')->first()->update(['ends_at' => now()->addYears(3)]);

        $this->actingAs($provider->user->fresh())->get(route('provider.invoices.show', Invoice::sole()))
            ->assertOk()
            ->assertSee(['plan '.$name, $period])
            ->assertDontSee('Plan Redenumit');
    }

    public function test_a_paid_plan_is_activated_only_after_the_payment_page(): void
    {
        $provider = $this->provider();
        $plan = SubscriptionPlan::where('price', '>', 0)->firstOrFail();
        $checkout = route('provider.subscription.checkout', $plan);

        $this->actingAs($provider->user)
            ->put(route('provider.subscription.update'), ['subscription_plan_id' => $plan->id])
            ->assertRedirect($checkout);
        $this->actingAs($provider->user)->get($checkout)
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Provider/Subscription/Checkout')
                ->where('plan.id', $plan->id));

        $this->assertDatabaseCount('provider_subscriptions', 0);
        $this->assertDatabaseCount('invoices', 0);

        $this->choose($provider, $plan);

        $this->assertSame($plan->id, $provider->fresh()->activePlan()->id);
        $this->actingAs($provider->user->fresh())->get($checkout)
            ->assertRedirect(route('provider.subscription.index'));
    }

    public function test_the_free_plan_is_not_invoiced(): void
    {
        $this->choose($this->provider(), SubscriptionPlan::where('slug', 'gratuit')->firstOrFail());

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_admin_lists_and_opens_invoices(): void
    {
        InvoiceSettings::save(['cui' => 'RO99999999']);
        $provider = $this->provider();
        $this->choose($provider, SubscriptionPlan::where('price', '>', 0)->firstOrFail());
        $invoice = Invoice::sole();
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('administration.invoices.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Administration/Invoices/Index')
                ->where('invoices.data.0.number', $invoice->number)
                ->where('counts.paid', 1));


        $this->actingAs($admin)->get(route('administration.invoices.show', $invoice))
            ->assertOk()
            ->assertSee($invoice->number)
            ->assertSeeInOrder(['Furnizor', 'RO99999999', 'Client', 'Test Company SRL', 'Total']);

        $this->actingAs($provider->user)->get(route('provider.invoices.show', $invoice))->assertOk();

        $this->actingAs($provider->user)->get(route('administration.invoices.index'))->assertForbidden();
    }
}
