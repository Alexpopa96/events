<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Notifications\NewQuoteRequestPendingApproval;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class VisibilityAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        Notification::fake();

        $this->category = Category::create(['name' => 'Fotografie', 'slug' => 'fotografie']);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole($role);

        return $user;
    }

    private function listing(string $status = 'published', string $providerStatus = 'active'): Listing
    {
        $profile = ProviderProfile::create([
            'user_id' => $this->user('furnizor')->id,
            'company_name' => 'Foto SRL',
            'slug' => 'foto-srl',
            'status' => $providerStatus,
        ]);

        return Listing::create([
            'provider_profile_id' => $profile->id,
            'category_id' => $this->category->id,
            'title' => 'Fotograf de nuntă',
            'slug' => 'fotograf-de-nunta',
            'price_type' => 'on_request',
            'status' => $status,
        ]);
    }

    private function quoteRequest(bool $platformOnly = false): QuoteRequest
    {
        $client = $this->user('client');

        return QuoteRequest::create([
            'category_id' => $this->category->id,
            'title' => 'Caut fotograf',
            'user_id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
            'phone' => '0722123456',
            'message' => 'Căutăm un fotograf.',
            'platform_only' => $platformOnly,
            'status' => 'open',
        ]);
    }

    public function test_listings_of_a_suspended_provider_are_hidden_from_the_public(): void
    {
        $listing = $this->listing('published', 'suspended');

        $this->get(route('listings.show', $listing->slug))->assertNotFound();
        $this->get(route('listings.index'))->assertInertia(fn (AssertableInertia $page) => $page->has('listings.data', 0));
        $this->assertSame(0, Listing::publiclyVisible()->count());
    }

    public function test_a_provider_without_a_published_listing_sees_no_requests(): void
    {
        $listing = $this->listing('draft');
        $lead = $this->quoteRequest();
        $provider = $listing->providerProfile->user;

        $this->actingAs($provider)->get(route('provider.leads.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('leads', 0));
        $this->actingAs($provider)->post(route('provider.leads.contacted', $lead))->assertNotFound();
    }

    public function test_platform_only_requests_keep_phone_and_email_private(): void
    {
        $listing = $this->listing();
        $this->quoteRequest(platformOnly: true);

        $this->actingAs($listing->providerProfile->user)->get(route('provider.leads.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('leads', 1)
                ->where('leads.0.phone', null)
                ->where('leads.0.email', null)
                ->where('leads.0.platform_only', true));
    }

    public function test_other_requests_show_contact_details(): void
    {
        $listing = $this->listing();
        $lead = $this->quoteRequest();

        $this->actingAs($listing->providerProfile->user)->get(route('provider.leads.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('leads.0.email', $lead->email));
    }

    public function test_moderation_emails_go_to_admins_when_no_support_address_is_set(): void
    {
        config(['mail.support_address' => null]);
        $admin = $this->user('admin');
        $client = $this->user('client');

        $this->actingAs($client)->post(route('quote-requests.store'), [
            'category_ids' => [$this->category->id],
            'title' => 'Caut fotograf',
            'message' => 'Căutăm un fotograf.',
            'name' => $client->name,
            'email' => $client->email,
            'phone' => '0722123456',
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($admin, NewQuoteRequestPendingApproval::class);
    }
}
