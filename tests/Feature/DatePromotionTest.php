<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DatePromotion;
use App\Models\Invoice;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\DatePromotionDecided;
use App\Notifications\FreeDayReminder;
use App\Notifications\NewDatePromotion;
use App\Support\PromotionSettings;
use Carbon\CarbonInterface;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DatePromotionTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private User $admin;

    private string $day;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);

        $this->category = Category::create(['name' => 'Foto', 'slug' => 'foto', 'is_active' => true]);
        $this->admin = User::factory()->create(['status' => true]);
        $this->admin->assignRole('admin');
        $this->day = today()->addMonth()->toDateString();
    }

    /** @return array{User, Listing} */
    private function provider(string $name, string $publishedAgo = '-1 day'): array
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole('furnizor');
        $profile = ProviderProfile::create(['user_id' => $user->id, 'company_name' => $name, 'slug' => $name, 'status' => 'active']);
        $listing = Listing::create([
            'provider_profile_id' => $profile->id, 'category_id' => $this->category->id, 'title' => $name, 'slug' => $name,
            'description' => 'x', 'status' => 'published', 'published_at' => now()->modify($publishedAgo),
        ]);

        return [$user, $listing];
    }

    private function promote(User $user, Listing $listing, ?string $day = null)
    {
        return $this->actingAs($user)->post(route('provider.promotions.store'), ['listing_id' => $listing->id, 'date' => $day ?? $this->day]);
    }

    private function titles(array $query): array
    {
        $titles = [];
        $this->get(route('listings.index', $query))->assertInertia(function ($page) use (&$titles) {
            $titles = array_column($page->toArray()['props']['listings']['data'], 'title');
        });

        return $titles;
    }

    public function test_a_confirmed_promotion_leads_the_search_for_that_day_only(): void
    {
        Notification::fake();
        [$user, $old] = $this->provider('veche', '-10 days');
        $this->provider('noua');

        $this->promote($user, $old)->assertSessionHasNoErrors();
        $promotion = DatePromotion::sole();
        $this->assertSame('29.00', $promotion->amount);
        Notification::assertSentTo($this->admin, NewDatePromotion::class);

        // Unpaid: nothing moves.
        auth()->logout();
        $this->assertSame(['noua', 'veche'], $this->titles(['available_on' => $this->day]));

        $this->actingAs($this->admin)->post(route('administration.date-promotions.confirm', $promotion))->assertSessionHas('success');
        $this->assertSame(DatePromotion::ACTIVE, $promotion->fresh()->status);
        $this->assertSame(1, Invoice::count());
        $this->assertStringContainsString('Promovare', Invoice::sole()->description);
        Notification::assertSentTo($user, DatePromotionDecided::class);

        auth()->logout();
        $this->assertSame(['veche', 'noua'], $this->titles(['available_on' => $this->day]));
        $this->assertSame(['noua', 'veche'], $this->titles([]));
        $this->assertSame(['noua', 'veche'], $this->titles(['available_on' => today()->addMonths(2)->toDateString()]));

        // Once the day is taken, the listing is no longer offered for it.
        $old->availabilityBlocks()->create(['provider_profile_id' => $old->provider_profile_id, 'date' => $this->day, 'source' => 'manual']);
        $this->assertSame(['noua'], $this->titles(['available_on' => $this->day]));
    }

    public function test_views_and_contacts_of_a_promotion_are_counted_per_person(): void
    {
        Notification::fake();
        [$user, $listing] = $this->provider('a');
        $this->promote($user, $listing);
        $promotion = DatePromotion::sole();
        $promotion->activate();

        $contact = fn () => $this->post(route('listings.event', $listing->slug), ['type' => 'phone_click'])->assertNoContent();

        // The provider looking at their own promotion counts for nothing.
        $this->titles(['available_on' => $this->day]);
        $this->assertSame(0, $promotion->views()->count());
        auth()->logout();

        // A click without having seen the promotion is not its doing.
        $contact();
        $this->assertSame(0, $promotion->views()->count());

        $this->titles(['available_on' => $this->day]);
        $this->titles(['available_on' => $this->day]);
        $this->titles([]);
        $contact();
        $contact();

        $stats = DatePromotion::withStats()->sole()->stats();
        $this->assertSame(['impressions' => 2, 'people' => 1, 'contacts' => 1], $stats);

        $this->actingAs($user)->get(route('provider.availability.index'))
            ->assertInertia(fn ($page) => $page->where('promotion.items.0.stats.contacts', 1));
    }

    public function test_providers_are_reminded_of_a_free_saturday_at_most_every_two_weeks(): void
    {
        Notification::fake();
        [$user, $listing] = $this->provider('a');
        [$optedOut] = $this->provider('b');
        $this->actingAs($optedOut)->put(route('provider.promotions.reminders'), ['enabled' => false])->assertRedirect();

        // The first Saturday in range is taken, so the one after it is offered.
        $first = today()->addDays(14);
        $first = $first->isSaturday() ? $first : $first->next(CarbonInterface::SATURDAY);
        $listing->availabilityBlocks()->create(['provider_profile_id' => $listing->provider_profile_id, 'date' => $first->toDateString(), 'source' => 'manual']);

        $this->artisan('promotions:remind-free-days')->assertSuccessful();
        $this->artisan('promotions:remind-free-days')->assertSuccessful();

        Notification::assertSentToTimes($user, FreeDayReminder::class, 1);
        Notification::assertNotSentTo($optedOut, FreeDayReminder::class);
        Notification::assertSentTo($user, FreeDayReminder::class, fn (FreeDayReminder $reminder) => str_contains(
            $reminder->toMail($user)->viewData['actionUrl'], 'promoveaza='.$first->addWeek()->toDateString()
        ));

        $this->travel(14)->days();
        $this->artisan('promotions:remind-free-days')->assertSuccessful();
        Notification::assertSentToTimes($user, FreeDayReminder::class, 2);
    }

    public function test_reminders_can_be_turned_off_from_the_email_without_signing_in(): void
    {
        [$user, $listing] = $this->provider('a');
        $profile = $listing->providerProfile;
        $mail = (new FreeDayReminder($listing, $this->day))->toMail($user);
        $url = $mail->viewData['unsubscribeUrl'];
        $this->assertStringContainsString($url, html_entity_decode((string) $mail->render()));

        // Following the link only asks, and a tampered one is refused.
        $this->get($url)->assertOk()->assertSee('Oprești mementourile?');
        $this->assertTrue((bool) $profile->fresh()->promotion_reminders);
        $this->post($url.'x')->assertForbidden();

        $this->post($url)->assertOk()->assertSee('Mementourile sunt oprite');
        $this->assertFalse((bool) $profile->fresh()->promotion_reminders);
    }

    public function test_only_free_days_of_own_published_listings_within_the_slot_limit(): void
    {
        PromotionSettings::save(['max_slots' => 1]);
        [$user, $listing] = $this->provider('a');
        [$other, $otherListing] = $this->provider('b');

        $this->promote($user, $otherListing)->assertSessionHasErrors('listing_id');
        $this->promote($user, $listing, today()->subDay()->toDateString())->assertSessionHasErrors('date');

        $listing->availabilityBlocks()->create(['provider_profile_id' => $listing->provider_profile_id, 'date' => $this->day, 'source' => 'manual']);
        $this->promote($user, $listing)->assertSessionHasErrors('date');
        $listing->availabilityBlocks()->delete();

        $this->promote($user, $listing)->assertSessionHasNoErrors();
        $this->promote($other, $otherListing)->assertSessionHasErrors('date');

        $promotion = DatePromotion::sole();
        $this->actingAs($other)->delete(route('provider.promotions.destroy', $promotion))->assertForbidden();
        $this->actingAs($user)->delete(route('provider.promotions.destroy', $promotion))->assertRedirect();
        $this->promote($other, $otherListing)->assertSessionHasNoErrors();
    }
}
