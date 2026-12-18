<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\Offer;
use App\Models\ProviderProfile;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Notifications\OfferReceived;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OfferProposalTest extends TestCase
{
    use RefreshDatabase;

    private User $provider;

    private User $client;

    private Listing $listing;

    private QuoteRequest $lead;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $category = Category::create(['slug' => 'fotografie', 'name' => 'Fotografie']);
        $county = County::create(['name' => 'Cluj']);
        $locality = Locality::create(['county_id' => $county->id, 'name' => 'Cluj-Napoca']);

        $this->provider = User::factory()->create(['status' => true]);
        $this->provider->assignRole('furnizor');
        ProviderProfile::create([
            'user_id' => $this->provider->id, 'company_name' => 'Foto Ștefan SRL', 'cui' => '12345678', 'slug' => 'foto',
            'county_id' => $county->id, 'locality_id' => $locality->id, 'status' => 'active',
        ]);
        $this->provider = $this->provider->fresh();

        $this->listing = Listing::create([
            'provider_profile_id' => $this->provider->providerProfile->id, 'category_id' => $category->id,
            'title' => 'Pachet foto', 'slug' => 'pachet-foto', 'status' => 'published',
        ]);

        $this->client = User::factory()->create(['status' => true]);
        $this->client->assignRole('client');

        $this->lead = QuoteRequest::create([
            'category_id' => $category->id, 'user_id' => $this->client->id, 'title' => 'Foto nuntă', 'name' => 'Ana Pop',
            'email' => $this->client->email, 'message' => 'Caut fotograf.', 'status' => 'open', 'city' => 'Cluj-Napoca',
            'guest_count' => '100 - 200', 'event_date' => today()->addMonths(3),
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return [
            'listing_id' => $this->listing->id,
            'items' => [['name' => 'Fotografie 8 ore', 'qty' => 1, 'unit_price' => 2000], ['name' => 'Album', 'qty' => 2, 'unit_price' => 250]],
            'event_date' => today()->addMonths(4)->toDateString(),
            'guest_count' => '150',
            'location' => 'Cluj-Napoca',
            'valid_until' => today()->addDays(10)->toDateString(),
            ...$overrides,
        ];
    }

    private function send(array $overrides = [])
    {
        return $this->actingAs($this->provider)->post(route('provider.leads.offer.store', $this->lead), $this->payload($overrides));
    }

    public function test_every_send_is_kept_and_the_request_is_not_changed(): void
    {
        Notification::fake();

        $this->send()->assertSessionHasNoErrors();
        $this->send(['items' => [['name' => 'Fotografie 8 ore', 'qty' => 1, 'unit_price' => 1800]], 'price' => 1])->assertSessionHasNoErrors();

        $offer = Offer::sole();
        $this->assertSame(1800, $offer->price);
        $this->assertSame([2500, 1800], $offer->revisions->pluck('price')->all());
        $this->assertSame([1, 2], $offer->revisions->pluck('version')->all());
        $this->assertSame('100 - 200', $this->lead->fresh()->guest_count);
        Notification::assertSentTo($this->client, OfferReceived::class);
    }

    public function test_a_withdrawn_offer_can_be_sent_again(): void
    {
        Notification::fake();
        $this->send();
        $this->actingAs($this->provider)->delete(route('provider.offers.destroy', Offer::sole()));

        $this->send()->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(Offer::SENT, Offer::sole()->status);
        $this->assertSame([1, 2], Offer::sole()->revisions->pluck('version')->all());
    }

    public function test_the_offer_has_its_own_page(): void
    {
        $this->actingAs($this->provider)->get(route('provider.leads.offer.create', $this->lead))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Provider/Offers/Create')->where('lead.id', $this->lead->id)->where('lead.offer', null));

        $this->lead->update(['status' => 'closed']);

        $this->actingAs($this->provider)->get(route('provider.leads.offer.create', $this->lead))->assertNotFound();
    }

    public function test_lines_must_be_complete(): void
    {
        $this->send(['items' => [['name' => '', 'qty' => 0, 'unit_price' => null]]])
            ->assertSessionHasErrors(['items.0.name', 'items.0.qty', 'items.0.unit_price']);
    }

    public function test_the_client_email_carries_the_pdf(): void
    {
        Notification::fake();
        $this->send();
        $offer = Offer::sole();

        $mail = (new OfferReceived($offer, revision: $offer->revisions->first()))->toMail($this->client);

        $this->assertSame('application/pdf', $mail->rawAttachments[0]['options']['mime']);
        $this->assertStringStartsWith('%PDF', $mail->rawAttachments[0]['data']);
        $this->assertStringContainsString('2.500', implode(' ', $mail->viewData['lines']));
    }

    public function test_only_the_two_sides_can_download_the_pdf(): void
    {
        Notification::fake();
        $this->send();
        $offer = Offer::sole();

        $this->actingAs($this->client)->get(route('offers.pdf', $offer))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->provider)->get(route('offers.pdf', $offer))->assertOk();

        $stranger = User::factory()->create(['status' => true]);
        $stranger->assignRole('client');
        $this->actingAs($stranger)->get(route('offers.pdf', $offer))->assertNotFound();
    }
}
