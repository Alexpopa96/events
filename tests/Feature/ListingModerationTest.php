<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\ListingApproved;
use App\Notifications\ListingRejected;
use App\Notifications\NewListingPendingApproval;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ListingModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        Notification::fake();
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole($role);

        return $user;
    }

    private function listing(string $status = 'pending_review', string $providerStatus = 'active'): Listing
    {
        $profile = ProviderProfile::create([
            'user_id' => $this->user('furnizor')->id,
            'company_name' => 'Foto SRL',
            'slug' => 'foto-srl',
            'status' => $providerStatus,
        ]);

        return Listing::create([
            'provider_profile_id' => $profile->id,
            'category_id' => Category::create(['name' => 'Fotografie', 'slug' => 'fotografie'])->id,
            'title' => 'Fotograf de nuntă',
            'slug' => 'fotograf-de-nunta',
            'price_type' => 'on_request',
            'status' => $status,
        ]);
    }

    /** The place the listing form always sends; a listing sent for review needs it. */
    private function place(): array
    {
        $county = \App\Models\County::firstOrCreate(['name' => 'Prahova']);

        return [
            'county_id' => $county->id,
            'locality_id' => \App\Models\Locality::firstOrCreate(['county_id' => $county->id, 'name' => 'Ploiesti'])->id,
        ];
    }

    private function submit(Listing $listing): void
    {
        $this->actingAs($listing->providerProfile->user)->put(route('provider.listings.update', $listing), [
            'title' => $listing->title,
            'category_id' => $listing->category_id,
            'price_type' => 'on_request',
            'deposit_type' => 'none',
            ...$this->place(),
            'action' => 'submit',
        ])->assertSessionHasNoErrors();
    }

    public function test_submitting_a_listing_notifies_admins_once(): void
    {
        $admin = $this->user('admin');
        $listing = $this->listing('draft');

        $this->submit($listing);
        $this->submit($listing->fresh());

        $this->assertSame('pending_review', $listing->fresh()->status);
        Notification::assertSentToTimes($admin, NewListingPendingApproval::class, 1);
    }

    public function test_admin_can_open_the_queue_and_a_listing(): void
    {
        $listing = $this->listing();
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('administration.listings.index'))->assertOk();
        $this->actingAs($admin)->get(route('administration.listings.show', $listing))->assertOk();
    }

    public function test_the_queue_shows_the_cover_photo(): void
    {
        $listing = $this->listing();
        $listing->media()->create(['type' => 'photo', 'path' => 'listings/a.jpg', 'is_cover' => false, 'position' => 0]);
        $listing->media()->create(['type' => 'photo', 'path' => 'listings/b.jpg', 'is_cover' => true, 'position' => 1]);

        $this->actingAs($this->user('admin'))->get(route('administration.listings.index'))
            ->assertInertia(fn (Assert $page) => $page->where('listings.data.0.cover_url', '/storage/listings/b.jpg'));
    }

    public function test_approving_publishes_the_listing_and_notifies_the_provider(): void
    {
        $listing = $this->listing();

        $this->actingAs($this->user('admin'))->post(route('administration.listings.approve', $listing));

        $listing->refresh();
        $this->assertSame('published', $listing->status);
        $this->assertNotNull($listing->published_at);
        // Visitors see it; staff are kept off the public site.
        auth()->logout();
        $this->get(route('listings.show', $listing->slug))->assertOk();
        Notification::assertSentTo($listing->providerProfile->user, ListingApproved::class);
    }

    public function test_rejecting_needs_a_reason_and_can_take_down_a_published_listing(): void
    {
        $listing = $this->listing('published');
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('administration.listings.reject', $listing))->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('administration.listings.reject', $listing), ['reason' => 'Fotografii neclare.']);

        $listing->refresh();
        $this->assertSame('rejected', $listing->status);
        $this->assertSame('Fotografii neclare.', $listing->rejection_reason);
        $this->assertNull($listing->published_at);
        Notification::assertSentTo($listing->providerProfile->user, ListingRejected::class);
    }

    public function test_a_draft_cannot_be_approved_or_viewed(): void
    {
        $listing = $this->listing('draft');
        $admin = $this->user('admin');

        $this->actingAs($admin)->get(route('administration.listings.show', $listing))->assertNotFound();
        $this->actingAs($admin)->post(route('administration.listings.approve', $listing))->assertStatus(409);
        $this->assertSame('draft', $listing->fresh()->status);
    }

    public function test_listing_of_an_inactive_provider_is_not_published(): void
    {
        $listing = $this->listing('pending_review', 'suspended');

        $this->actingAs($this->user('admin'))->post(route('administration.listings.approve', $listing));

        $this->assertSame('pending_review', $listing->fresh()->status);
    }

    public function test_providers_cannot_moderate(): void
    {
        $listing = $this->listing();

        $this->actingAs($listing->providerProfile->user)
            ->post(route('administration.listings.approve', $listing))
            ->assertForbidden();
    }
}
