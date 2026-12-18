<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\ProviderProfile;
use App\Models\QuoteRequest;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private Listing $listing;

    private QuoteRequest $lead;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $category = Category::create(['slug' => 'fotografie', 'name' => 'Fotografie']);
        $this->provider = $this->makeProvider('foto-srl');

        $this->listing = Listing::create([
            'provider_profile_id' => $this->provider->providerProfile->id,
            'category_id' => $category->id,
            'title' => 'Pachet foto',
            'slug' => 'pachet-foto',
            'status' => 'published',
            'deposit_type' => 'percent',
            'deposit_value' => 30,
        ]);

        $client = User::factory()->create(['status' => true]);
        $client->assignRole('client');

        $this->lead = QuoteRequest::create([
            'category_id' => $category->id,
            'user_id' => $client->id,
            'title' => 'Foto nunta',
            'name' => $client->name,
            'email' => $client->email,
            'message' => 'Caut fotograf.',
            'status' => 'open',
        ]);
    }

    private function makeProvider(string $slug): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole('furnizor');
        ProviderProfile::create(['user_id' => $user->id, 'company_name' => $slug, 'slug' => $slug, 'status' => 'active']);

        return $user->fresh();
    }

    private function sendOffer(array $data = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->provider)->post(route('provider.leads.offer.store', $this->lead), $data + [
            'listing_id' => $this->listing->id,
            'price' => 2000,
            'valid_until' => now()->addDays(5)->toDateString(),
        ]);
    }

    public function test_the_offer_takes_the_advance_of_the_listing_unless_changed(): void
    {
        $this->sendOffer()->assertSessionHasNoErrors();
        $this->assertSame(600, Offer::sole()->depositAmount());

        $this->sendOffer(['deposit_type' => 'fixed', 'deposit_value' => 500])->assertSessionHasNoErrors();
        $this->assertSame(500, Offer::sole()->depositAmount());
        $this->assertSame(500.0, Offer::sole()->revisions->last()->deposit_value);

        $this->sendOffer(['deposit_type' => 'fixed', 'deposit_value' => 2500])->assertSessionHasErrors('deposit_value');
    }

    public function test_an_accepted_offer_is_a_booking_whose_advance_can_be_marked_received(): void
    {
        $this->sendOffer(['event_date' => now()->addMonth()->toDateString()]);
        $offer = Offer::sole();

        $this->actingAs($this->provider)->patch(route('provider.bookings.deposit', $offer), ['paid' => true])->assertForbidden();

        $this->actingAs($this->lead->user)->post(route('offers.accept', $offer));
        $this->actingAs($this->provider)->patch(route('provider.bookings.deposit', $offer), ['paid' => true])->assertRedirect();

        $this->actingAs($this->provider)->get(route('provider.bookings.index'))->assertInertia(fn (Assert $page) => $page
            ->component('Provider/Bookings/Index')
            ->where('bookings.0.deposit', 600)
            ->where('bookings.0.remaining', 1400)
            ->where('totals.collected', 600)
            ->where('totals.due', 0));
    }

    public function test_another_provider_cannot_touch_the_booking(): void
    {
        $this->sendOffer();
        $offer = Offer::sole();
        $offer->update(['status' => Offer::ACCEPTED]);
        $other = $this->makeProvider('alt-srl');

        $this->actingAs($other)->patch(route('provider.bookings.deposit', $offer), ['paid' => true])->assertNotFound();
        $this->actingAs($other)->get(route('provider.bookings.index'))->assertInertia(fn (Assert $page) => $page->has('bookings', 0));
    }
}
