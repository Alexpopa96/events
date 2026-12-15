<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\ProviderProfile;
use App\Models\QuoteRequest;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadAreaTest extends TestCase
{
    use RefreshDatabase;

    private Category $photo;

    private Category $music;

    private County $prahova;

    private County $dambovita;

    private County $cluj;

    private User $user;

    private ProviderProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $this->photo = Category::create(['slug' => 'fotografie', 'name' => 'Fotografie', 'is_active' => true]);
        $this->music = Category::create(['slug' => 'muzica', 'name' => 'Muzica', 'is_active' => true]);
        $this->prahova = County::create(['name' => 'Prahova']);
        $this->dambovita = County::create(['name' => 'Dambovita']);
        $this->cluj = County::create(['name' => 'Cluj']);

        $this->user = User::factory()->create(['status' => true]);
        $this->user->assignRole('furnizor');
        $this->profile = ProviderProfile::create(['user_id' => $this->user->id, 'company_name' => 'Foto SRL', 'slug' => 'foto-srl', 'county_id' => $this->prahova->id, 'status' => 'active']);
    }

    /** The provider's published listing, based in Prahova. */
    private function listing(array $attributes = [], array $extraCounties = []): Listing
    {
        $listing = $this->profile->listings()->create($attributes + [
            'category_id' => $this->photo->id,
            'title' => 'Foto',
            'slug' => 'foto-'.random_int(1000, 9999),
            'county_id' => $this->prahova->id,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $listing->servedCounties()->attach($extraCounties);

        return $listing;
    }

    private function lead(?County $county, ?Category $category = null, array $overrides = []): QuoteRequest
    {
        $client = User::factory()->create(['status' => true]);

        return QuoteRequest::create($overrides + [
            'category_id' => ($category ?? $this->photo)->id,
            'user_id' => $client->id,
            'county_id' => $county?->id,
            'title' => 'Cerere '.($county?->name ?? 'oriunde'),
            'name' => $client->name,
            'email' => $client->email,
            'message' => 'Caut fotograf.',
            'status' => 'open',
        ]);
    }

    private function visibleTitles(): array
    {
        return QuoteRequest::visibleTo($this->profile->fresh())->orderBy('title')->pluck('title')->all();
    }

    public function test_a_provider_sees_requests_from_the_counties_they_serve_in_their_category(): void
    {
        $this->listing(extraCounties: [$this->dambovita->id]);

        $this->lead($this->prahova);
        $this->lead($this->dambovita);
        $this->lead($this->cluj);
        $this->lead($this->prahova, $this->music);

        $this->assertSame(['Cerere Dambovita', 'Cerere Prahova'], $this->visibleTitles());
    }

    public function test_serving_the_whole_country_shows_every_county(): void
    {
        $this->listing(['serves_nationwide' => true]);

        $this->lead($this->cluj);
        $this->lead($this->prahova);
        $this->lead($this->cluj, $this->music);

        $this->assertSame(['Cerere Cluj', 'Cerere Prahova'], $this->visibleTitles());
    }

    public function test_a_request_without_a_county_is_open_to_the_whole_category(): void
    {
        $this->listing();

        $this->lead(null);
        $this->lead(null, $this->music);

        $this->assertSame(['Cerere oriunde'], $this->visibleTitles());
    }

    public function test_each_listing_counts_for_its_own_category_and_counties(): void
    {
        // Photography only in Prahova, music in Cluj: a photography request from Cluj is nobody's here.
        $this->listing();
        $this->listing(['category_id' => $this->music->id, 'county_id' => $this->cluj->id]);

        $this->lead($this->cluj, $this->photo);
        $this->lead($this->cluj, $this->music);

        $this->assertSame(['Cerere Cluj'], $this->visibleTitles());
    }

    public function test_listings_that_are_not_public_do_not_open_any_area(): void
    {
        $this->listing(['status' => 'draft'], [$this->cluj->id]);
        $hidden = $this->listing(extraCounties: [$this->cluj->id]);
        // Hidden the way the plan does it, without touching the model (saving would re-sync visibility).
        Listing::whereKey($hidden->id)->toBase()->update(['hidden_by_plan' => true]);

        $this->lead($this->prahova);
        $this->lead($this->cluj);

        $this->assertSame([], $this->visibleTitles());
    }

    public function test_requests_sent_to_the_provider_are_visible_wherever_they_come_from(): void
    {
        $this->lead($this->cluj, overrides: ['provider_profile_id' => $this->profile->id]);
        $this->lead($this->cluj, overrides: ['provider_profile_id' => ProviderProfile::create(['user_id' => User::factory()->create()->id, 'company_name' => 'Alt SRL', 'slug' => 'alt'])->id]);

        $this->assertSame(['Cerere Cluj'], $this->visibleTitles());
    }

    public function test_the_leads_page_follows_the_area(): void
    {
        $this->listing();
        $inside = $this->lead($this->prahova);
        $this->lead($this->cluj);

        $this->actingAs($this->user)->get(route('provider.leads.index'))
            ->assertInertia(fn ($page) => $page->has('leads', 1)->where('leads.0.id', $inside->id));
    }

    public function test_an_offer_needs_a_lead_in_the_providers_area_but_an_answered_one_stays_editable(): void
    {
        $this->listing();
        $outside = $this->lead($this->cluj);
        $inside = $this->lead($this->prahova);

        $offer = fn (QuoteRequest $lead) => $this->actingAs($this->user)->post(route('provider.leads.offer.store', $lead), [
            'listing_id' => $this->profile->listings()->value('id'),
            'price' => 1000,
            'valid_until' => now()->addDays(3)->toDateString(),
        ]);

        $offer($outside)->assertNotFound();
        $this->assertSame(0, Offer::count());

        $offer($inside)->assertRedirect();
        $this->assertSame(1, Offer::count());

        // The provider drops out of Prahova afterwards; the offer already sent can still be edited.
        $this->profile->listings()->update(['county_id' => $this->cluj->id]);
        $offer($inside)->assertRedirect();
        $this->assertSame(1, Offer::count());
    }
}
