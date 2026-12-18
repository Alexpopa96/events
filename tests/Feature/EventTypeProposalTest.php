<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EventType;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Notifications\EventTypeApproved;
use App\Notifications\EventTypeRejected;
use App\Notifications\NewEventTypeProposed;
use App\Support\EventTypes;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class EventTypeProposalTest extends TestCase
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

    private function propose(string $name): Listing
    {
        $this->actingAs($this->provider)->post(route('provider.listings.store'), [
            'title' => 'Foto',
            'category_id' => Category::create(['name' => 'Fotograf', 'slug' => 'fotograf'])->id,
            'price_type' => 'on_request',
            'deposit_type' => 'none',
            'event_types' => ['nunta'],
            'new_event_type' => $name,
        ])->assertSessionHasNoErrors();

        return Listing::sole();
    }

    public function test_a_proposed_type_is_private_until_approved(): void
    {
        $listing = $this->propose('majorat');
        $type = EventType::where('value', 'majorat')->sole();

        $this->assertSame(['nunta', 'majorat'], $listing->event_types);
        $this->assertNotContains('majorat', EventTypes::values());
        Notification::assertSentTo($this->admin, NewEventTypeProposed::class);
        $this->actingAs($this->admin)->get(route('administration.nomenclatures.index'))->assertOk();

        $this->actingAs($this->admin)
            ->post(route('administration.event-types.approve', $type), ['name' => 'Majorat'])
            ->assertSessionHasNoErrors();

        $this->assertContains('majorat', EventTypes::values());
        Notification::assertSentTo($this->provider, EventTypeApproved::class);
    }

    public function test_rejecting_a_type_takes_it_off_the_listings(): void
    {
        $listing = $this->propose('majorat');

        $this->actingAs($this->admin)
            ->post(route('administration.event-types.reject', EventType::where('value', 'majorat')->sole()), ['reason' => 'Nu se potrivește.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['nunta'], $listing->fresh()->event_types);
        Notification::assertSentTo($this->provider, EventTypeRejected::class);
    }

    public function test_an_existing_name_reuses_the_built_in_type(): void
    {
        $this->assertSame(['nunta', 'botez'], $this->propose('Botez')->event_types);
        $this->assertDatabaseMissing('event_types', ['approval_status' => EventType::PENDING]);
    }
}
