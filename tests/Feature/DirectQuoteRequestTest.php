<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\ProviderProfile;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Notifications\DirectQuoteRequestReceived;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DirectQuoteRequestTest extends TestCase
{
    use RefreshDatabase;

    private function makeListing(Category $category, string $slug): Listing
    {
        $county = County::firstOrCreate(['name' => 'Cluj']);
        $locality = Locality::firstOrCreate(['county_id' => $county->id, 'name' => 'Cluj-Napoca']);
        $user = User::factory()->create();
        $user->assignRole('furnizor');

        $profile = ProviderProfile::create([
            'user_id' => $user->id, 'company_name' => $slug, 'cui' => (string) $user->id, 'slug' => $slug,
            'county_id' => $county->id, 'locality_id' => $locality->id, 'status' => 'active',
        ]);

        return Listing::create([
            'provider_profile_id' => $profile->id, 'category_id' => $category->id, 'title' => $slug, 'slug' => $slug,
            'description' => 'Descriere.', 'county_id' => $county->id, 'locality_id' => $locality->id,
            'price_type' => 'on_request', 'status' => 'published', 'published_at' => now(),
        ]);
    }

    public function test_form_request_reaches_only_the_chosen_provider(): void
    {
        Notification::fake();
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $category = Category::create(['name' => 'Fotografie', 'slug' => 'fotografie']);
        $chosen = $this->makeListing($category, 'ales');
        $other = $this->makeListing($category, 'altul');
        $client = User::factory()->create();
        $client->assignRole('client');

        $this->actingAs($client)
            ->post(route('listings.request-quote', $chosen->slug), ['phone' => '0722123456', 'guest_count' => 80, 'message' => 'Sunteți liberi?'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $request = QuoteRequest::sole();

        $this->assertSame($chosen->provider_profile_id, $request->provider_profile_id);
        $this->assertTrue(QuoteRequest::visibleTo($chosen->providerProfile)->exists());
        $this->assertFalse(QuoteRequest::visibleTo($other->providerProfile)->exists());
        $this->assertFalse(QuoteRequest::publiclyListed()->exists());
        Notification::assertSentTo($chosen->providerProfile->user, DirectQuoteRequestReceived::class);

        $this->actingAs($other->providerProfile->user)
            ->post(route('provider.leads.offer.store', $request), [])
            ->assertNotFound();
    }
}
