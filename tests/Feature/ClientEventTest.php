<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\County;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\ProviderProfile;
use App\Models\SavedSearch;
use App\Models\User;
use App\Notifications\EventMatches;
use App\Notifications\EventReminder;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClientEventTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private Category $dj;

    private Category $photo;

    private County $cluj;

    private County $bihor;

    private ProviderProfile $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $this->client = User::factory()->create();
        $this->client->assignRole('client');

        $this->dj = Category::create(['slug' => 'dj', 'name' => 'DJ']);
        $this->photo = Category::create(['slug' => 'fotograf', 'name' => 'Fotograf']);
        $this->cluj = County::create(['name' => 'Cluj']);
        $this->bihor = County::create(['name' => 'Bihor']);

        $owner = User::factory()->create();
        $owner->assignRole('furnizor');
        $this->provider = ProviderProfile::create([
            'user_id' => $owner->id,
            'company_name' => 'DJ Party SRL',
            'cui' => '12345678',
            'slug' => 'dj-party',
            'county_id' => $this->cluj->id,
            'locality_id' => Locality::create(['county_id' => $this->cluj->id, 'name' => 'Cluj-Napoca'])->id,
            'status' => 'active',
        ]);
    }

    private function listing(string $slug, Category $category, County $county, array $overrides = []): Listing
    {
        return Listing::create([
            'provider_profile_id' => $this->provider->id,
            'category_id' => $category->id,
            'county_id' => $county->id,
            'title' => $slug,
            'slug' => $slug,
            'status' => 'published',
            'price_type' => 'starting_from',
            'price_from' => 1000,
            'published_at' => now(),
            ...$overrides,
        ]);
    }

    private function event(array $overrides = []): ClientEvent
    {
        return ClientEvent::create([
            'user_id' => $this->client->id,
            'category_ids' => [$this->dj->id],
            'county_id' => $this->cluj->id,
            'notify_frequency' => 'daily',
            ...$overrides,
        ]);
    }

    public function test_answers_are_kept_step_by_step_and_can_be_finished_later(): void
    {
        $this->actingAs($this->client)->get(route('my-event.edit'))->assertOk();

        $this->actingAs($this->client)
            ->put(route('my-event.update'), ['county_id' => $this->cluj->id, 'leave' => true])
            ->assertRedirect(route('home'));

        $this->assertNull($this->client->clientEvent()->first()->completed_at);

        // Each request reads the user anew, as in real life.
        $this->actingAs($this->client->fresh())
            ->put(route('my-event.update'), ['category_ids' => [$this->dj->id], 'finish' => true])
            ->assertRedirect(route('home'));

        $event = $this->client->clientEvent()->first();
        $this->assertNotNull($event->completed_at);
        $this->assertSame($this->cluj->id, $event->county_id);
        $this->assertSame(1, ClientEvent::count());
    }

    public function test_a_past_date_is_rejected_but_the_current_month_is_accepted(): void
    {
        $this->travelTo('2027-03-20');

        $this->actingAs($this->client)
            ->put(route('my-event.update'), ['event_date' => '2027-03-01', 'date_precision' => 'day'])
            ->assertSessionHasErrors('event_date');

        $this->actingAs($this->client)
            ->put(route('my-event.update'), ['event_date' => '2027-03-01', 'date_precision' => 'month'])
            ->assertSessionHasNoErrors();
    }

    public function test_home_puts_matching_listings_first_without_hiding_the_rest(): void
    {
        $this->listing('dj-cluj', $this->dj, $this->cluj, ['published_at' => now()->subMonth()]);
        $this->listing('foto-bihor', $this->photo, $this->bihor);
        $this->event();

        $this->actingAs($this->client)->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Client/Dashboard')
            ->where('listings.0.slug', 'dj-cluj')
            ->has('listings', 2)
            ->where('personal.plan.0.status', 'todo')
            ->where('personal.sections.0.listings.0.slug', 'dj-cluj'));

        $this->actingAs($this->client)->get(route('listings.index'))->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'recommended')
            ->where('listings.data.0.slug', 'dj-cluj')
            ->has('listings.data', 2));
    }

    public function test_promoted_listings_stay_first_in_the_recommended_order(): void
    {
        $this->listing('dj-cluj', $this->dj, $this->cluj);
        $this->listing('foto-bihor-promovat', $this->photo, $this->bihor, ['is_featured' => true, 'published_at' => now()->subMonth()]);
        $this->event();

        $this->actingAs($this->client)->get(route('listings.index'))->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'recommended')
            ->where('listings.data.0.slug', 'foto-bihor-promovat'));
    }

    public function test_the_plan_follows_what_the_client_already_did(): void
    {
        $listing = $this->listing('dj-cluj', $this->dj, $this->cluj);
        $this->event();
        $this->client->favorites()->create(['listing_id' => $listing->id]);

        $this->actingAs($this->client)->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('personal.plan.0.status', 'favorite'));
    }

    public function test_new_matching_listings_are_sent_once(): void
    {
        Notification::fake();
        $this->event();
        $this->travel(1)->hours();
        $this->listing('dj-cluj', $this->dj, $this->cluj);
        $this->listing('dj-bihor', $this->dj, $this->bihor);

        $this->artisan('client-events:notify');
        $this->artisan('client-events:notify');

        Notification::assertSentToTimes($this->client, EventMatches::class, 1);
    }

    public function test_listings_a_saved_search_already_covers_are_not_repeated(): void
    {
        Notification::fake();
        $this->event();
        SavedSearch::factory()->create(['user_id' => $this->client->id, 'filters' => ['categories' => ['dj']]]);
        $this->travel(1)->hours();
        $this->listing('dj-cluj', $this->dj, $this->cluj);

        $this->artisan('client-events:notify');

        Notification::assertNotSentTo($this->client, EventMatches::class);
    }

    public function test_nothing_is_sent_to_clients_who_chose_never(): void
    {
        Notification::fake();
        $this->event(['notify_frequency' => 'never', 'event_date' => today()->addDays(60), 'date_precision' => 'day']);
        $this->travel(8)->days();
        $this->listing('dj-cluj', $this->dj, $this->cluj);

        $this->artisan('client-events:notify');

        Notification::assertNothingSent();
    }

    public function test_the_client_is_reminded_once_per_milestone(): void
    {
        Notification::fake();
        $this->event(['event_date' => today()->addDays(100), 'date_precision' => 'day']);
        $this->travel(15)->days();

        $this->artisan('client-events:notify');
        $this->artisan('client-events:notify');

        Notification::assertSentToTimes($this->client, EventReminder::class, 1);
    }
}
