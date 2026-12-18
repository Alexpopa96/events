<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\EventGuest;
use App\Models\EventMember;
use App\Models\Offer;
use App\Models\ProviderProfile;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Notifications\EventInvitation;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventPlanningTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $partner;

    private ClientEvent $event;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $this->owner = $this->client('ana@example.com');
        $this->partner = $this->client('mihai@example.com');
        $this->event = ClientEvent::create([
            'user_id' => $this->owner->id,
            'event_type' => 'nunta',
            'event_date' => now()->addMonths(10)->toDateString(),
            'date_precision' => 'day',
        ]);
    }

    private function client(string $email): User
    {
        $user = User::factory()->create(['status' => true, 'email' => $email]);
        $user->assignRole('client');

        return $user;
    }

    private function acceptedOffer(): Offer
    {
        $category = Category::create(['slug' => 'fotograf', 'name' => 'Fotograf']);
        $user = User::factory()->create(['status' => true]);
        $profile = ProviderProfile::create(['user_id' => $user->id, 'company_name' => 'Foto', 'slug' => 'foto', 'status' => 'active']);
        $request = QuoteRequest::create([
            'category_id' => $category->id, 'user_id' => $this->owner->id, 'name' => 'Ana',
            'email' => 'ana@example.com', 'message' => 'Caut fotograf.', 'status' => 'closed',
        ]);

        return Offer::create([
            'quote_request_id' => $request->id, 'provider_profile_id' => $profile->id, 'price' => 3000,
            'deposit_type' => 'percent', 'deposit_value' => 30, 'deposit_paid_at' => now(),
            'valid_until' => now()->addWeek(), 'status' => Offer::ACCEPTED, 'responded_at' => now(),
        ]);
    }

    public function test_the_checklist_is_built_once_and_ticks_what_is_booked(): void
    {
        $this->acceptedOffer();

        $this->actingAs($this->owner)->get(route('planning.checklist'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Client/Planning/Checklist')
            ->where('tasks', fn ($tasks) => collect($tasks)->firstWhere('category_slug', 'fotograf')['booked'] === true));

        $count = $this->event->tasks()->count();
        $this->get(route('planning.checklist'))->assertOk();
        $this->assertSame($count, $this->event->tasks()->count());

        $this->post(route('planning.tasks.store'), ['title' => 'Cumpără lumânări'])->assertSessionHasNoErrors();
        $this->event->refresh()->update(['event_type' => 'botez']);
        $this->actingAs($this->owner->fresh())->get(route('planning.checklist'))->assertOk();
        $this->assertTrue($this->event->tasks()->where('key', 'church')->exists());
        $this->assertTrue($this->event->tasks()->where('title', 'Cumpără lumânări')->exists());
    }

    public function test_the_budget_adds_bookings_and_expenses(): void
    {
        $this->acceptedOffer();
        $this->actingAs($this->owner);

        $this->put(route('planning.budget.total'), ['total' => 10000])->assertSessionHasNoErrors();
        $this->post(route('planning.expenses.store'), ['title' => 'Rochie', 'amount' => 2000, 'paid_amount' => 500])->assertSessionHasNoErrors();
        $this->post(route('planning.expenses.store'), ['title' => 'Inele', 'amount' => 100, 'paid_amount' => 200])->assertSessionHasErrors('paid_amount');

        $this->get(route('planning.budget'))->assertInertia(fn (Assert $page) => $page
            ->where('total', 10000)
            ->where('committed', 5000)
            ->where('paid', 1400));
    }

    public function test_an_expense_keeps_its_category_vendor_deadline_and_notes(): void
    {
        $this->actingAs($this->owner);

        $this->post(route('planning.expenses.store'), [
            'title' => 'Tort', 'category' => 'mancare', 'vendor' => 'Cofetăria Dulce', 'amount' => 900,
            'paid_amount' => 300, 'due_date' => now()->addMonth()->toDateString(), 'notes' => 'Rest la livrare',
        ])->assertSessionHasNoErrors();
        $this->post(route('planning.expenses.store'), ['title' => 'Alt', 'category' => 'inexistent', 'amount' => 10])->assertSessionHasErrors('category');

        $this->get(route('planning.budget'))->assertInertia(fn (Assert $page) => $page
            ->where('expenses.0.category', 'mancare')
            ->where('expenses.0.category_label', 'Mâncare și băuturi')
            ->where('expenses.0.vendor', 'Cofetăria Dulce')
            ->where('expenses.0.notes', 'Rest la livrare')
            ->has('expenseCategories', 9));
    }

    public function test_a_guest_answers_from_their_link(): void
    {
        $this->actingAs($this->owner)->post(route('planning.guests.store'), ['name' => 'Familia Pop', 'party_size' => 3])->assertSessionHasNoErrors();
        $guest = EventGuest::sole();
        auth()->logout();

        $this->get(route('invitation.show', $guest->token))->assertOk()->assertInertia(fn (Assert $page) => $page->component('Invitation/Show'));
        $this->post(route('invitation.respond', $guest->token), ['status' => 'yes', 'attending' => 5])->assertSessionHasErrors('attending');
        $this->post(route('invitation.respond', $guest->token), ['status' => 'yes', 'attending' => 2])->assertSessionHasNoErrors();
        $this->assertSame(2, $guest->fresh()->attending);

        $this->event->update(['invitation' => ['title' => 'Nunta', 'respond_by' => now()->subDay()->toDateString()]]);
        $this->post(route('invitation.respond', $guest->token), ['status' => 'no'])->assertForbidden();
    }

    public function test_an_invited_partner_shares_the_event_after_accepting(): void
    {
        $offer = $this->acceptedOffer();
        $this->actingAs($this->owner)->post(route('planning.team.store'), ['email' => 'Mihai@example.com'])->assertSessionHasNoErrors();
        Notification::assertSentOnDemand(EventInvitation::class);
        $member = EventMember::sole();

        $this->actingAs($this->partner)->get(route('quote-requests.compare', $offer->quote_request_id))->assertForbidden();
        $this->actingAs($this->client('altul@example.com'))->post(route('planning.team.accept', $member))->assertForbidden();

        $this->actingAs($this->partner)->post(route('planning.team.accept', $member))->assertRedirect(route('planning.checklist'));
        $this->get(route('quote-requests.compare', $offer->quote_request_id))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Client/Planning/Compare')->where('isAuthor', false)->has('offers', 1));
        $this->get(route('planning.budget'))->assertInertia(fn (Assert $page) => $page->where('committed', 3000));
        $this->post(route('planning.team.store'), ['email' => 'x@example.com'])->assertForbidden();

        $this->delete(route('planning.team.destroy', $member));
        $this->get(route('quote-requests.compare', $offer->quote_request_id))->assertForbidden();
    }

    public function test_a_client_cannot_touch_another_events_entries(): void
    {
        $guest = $this->event->guests()->create(['name' => 'Ion', 'party_size' => 1]);
        ClientEvent::create(['user_id' => $this->partner->id]);

        $this->actingAs($this->partner)->delete(route('planning.guests.destroy', $guest))->assertForbidden();
    }
}
