<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EventType;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\CategoryApproved;
use App\Notifications\CategoryRejected;
use App\Notifications\EventTypeApproved;
use App\Notifications\NewCategoryProposed;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CategoryProposalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        Notification::fake();

        $this->admin = $this->user('admin');
        $this->provider = $this->user('furnizor');

        ProviderProfile::create([
            'user_id' => $this->provider->id,
            'company_name' => 'Foto SRL',
            'slug' => 'foto-srl',
            'status' => 'active',
        ]);
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole($role);

        return $user;
    }

    private function propose(): Listing
    {
        $this->actingAs($this->provider)->post(route('provider.listings.store'), [
            'title' => 'Artificii de nuntă',
            'new_category' => 'foc de artificii',
            'price_type' => 'on_request',
            'deposit_type' => 'none',
        ])->assertSessionHasNoErrors();

        return Listing::sole();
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
        $this->actingAs($this->provider)->put(route('provider.listings.update', $listing), [
            'title' => $listing->title,
            'category_id' => $listing->category_id,
            'price_type' => 'on_request',
            'deposit_type' => 'none',
            ...$this->place(),
            'action' => 'submit',
        ])->assertSessionHasNoErrors();
    }

    public function test_a_proposed_category_stays_hidden_and_notifies_admins(): void
    {
        $category = $this->propose()->category;

        $this->assertSame('Foc de artificii', $category->name);
        $this->assertFalse($category->is_active);
        $this->assertSame(Category::PENDING, $category->approval_status);
        Notification::assertSentTo($this->admin, NewCategoryProposed::class);
    }

    public function test_a_proposed_category_can_be_approved_on_its_own(): void
    {
        $listing = $this->propose();
        $this->submit($listing);

        $this->actingAs($this->admin)->get(route('administration.nomenclatures.index'))->assertOk();
        $this->actingAs($this->admin)
            ->post(route('administration.categories.approve', $listing->category), ['name' => 'Focuri de artificii'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($listing->category->fresh()->is_active);
        Notification::assertSentTo($this->provider, CategoryApproved::class);

        $this->actingAs($this->admin)->post(route('administration.listings.approve', $listing));
        $this->assertSame('published', $listing->fresh()->status);
    }

    public function test_approving_the_listing_also_approves_what_was_proposed_with_it(): void
    {
        $listing = $this->propose();
        $this->submit($listing);

        $type = EventType::create(['value' => 'gala', 'label' => 'Gală', 'approval_status' => EventType::PENDING]);
        $unused = EventType::create(['value' => 'targ', 'label' => 'Târg', 'approval_status' => EventType::PENDING]);
        $listing->update(['event_types' => ['gala']]);

        $this->actingAs($this->admin)->post(route('administration.listings.approve', $listing))->assertSessionHas('success');

        $this->assertSame('published', $listing->fresh()->status);
        $this->assertSame(Category::APPROVED, $listing->category->fresh()->approval_status);
        $this->assertTrue($listing->category->fresh()->is_active);
        $this->assertSame(EventType::APPROVED, $type->fresh()->approval_status);
        $this->assertSame(EventType::PENDING, $unused->fresh()->approval_status);
        Notification::assertSentTo($this->provider, CategoryApproved::class);
        Notification::assertSentTo($this->provider, EventTypeApproved::class);
    }

    public function test_rejecting_a_category_returns_the_listing_to_the_provider(): void
    {
        $listing = $this->propose();
        $this->submit($listing);

        $this->actingAs($this->admin)
            ->post(route('administration.categories.reject', $listing->category), ['reason' => 'Există deja.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $listing->fresh()->status);
        Notification::assertSentTo($this->provider, CategoryRejected::class);

        $this->actingAs($this->provider)->put(route('provider.listings.update', $listing), [
            'title' => $listing->title,
            'category_id' => $listing->category_id,
            'price_type' => 'on_request',
            'deposit_type' => 'none',
            ...$this->place(),
            'action' => 'submit',
        ])->assertSessionHasErrors('category_id');
    }

    public function test_an_existing_name_reuses_the_category_and_providers_cannot_moderate(): void
    {
        $existing = Category::create(['name' => 'Foc de artificii', 'slug' => 'foc-de-artificii']);

        $this->assertSame($existing->id, $this->propose()->category_id);
        $this->actingAs($this->provider)->get(route('administration.nomenclatures.index'))->assertForbidden();
    }
}
