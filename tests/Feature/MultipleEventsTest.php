<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Support\Planning\PlanningEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MultipleEventsTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private ClientEvent $wedding;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = $this->client();
        $this->wedding = ClientEvent::create(['user_id' => $this->client->id, 'event_type' => 'nunta']);
    }

    private function client(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('submit quote request'));

        return $user;
    }

    private function selected(): ?ClientEvent
    {
        return PlanningEvent::for($this->client->fresh());
    }

    private function request(): QuoteRequest
    {
        $category = Category::firstOrCreate(['slug' => 'dj'], ['name' => 'DJ', 'is_active' => true]);

        return QuoteRequest::create([
            'user_id' => $this->client->id,
            'category_id' => $category->id,
            'name' => 'Ana',
            'email' => 'ana@example.com',
            'phone' => '+40722000000',
            'message' => 'Salut',
            'status' => 'open',
        ]);
    }

    public function test_a_new_event_is_selected_and_the_client_can_switch_back(): void
    {
        $this->actingAs($this->client)->post(route('events.store'))->assertRedirect(route('my-event.edit'));
        $second = $this->selected();
        $this->assertNotSame($this->wedding->id, $second->id);

        // A blank one is reused.
        $this->post(route('events.store'));
        $this->assertSame(2, ClientEvent::count());

        $this->put(route('my-event.update'), ['name' => 'Botezul Mariei', 'event_type' => 'botez'])->assertSessionHasNoErrors();
        $this->assertSame('Botezul Mariei', $second->fresh()->name);
        $this->assertSame('nunta', $this->wedding->fresh()->event_type);

        $this->actingAs($this->client->fresh())->post(route('events.select', $this->wedding->id));
        $this->assertSame($this->wedding->id, $this->selected()->id);
    }

    public function test_requests_and_planning_stay_with_their_event(): void
    {
        $first = $this->request();
        $baptism = ClientEvent::create(['user_id' => $this->client->id, 'event_type' => 'botez']);
        $second = $this->request();

        $this->assertSame($this->wedding->id, $first->client_event_id);
        $this->assertSame($baptism->id, $second->client_event_id);

        $this->wedding->guests()->create(['name' => 'Ion', 'party_size' => 2]);

        $this->actingAs($this->client->fresh())->get(route('planning.guests'))
            ->assertInertia(fn ($page) => $page->has('guests', 0)->has('myEvents.items', 2)->where('myEvents.currentId', $baptism->id));
    }

    public function test_only_your_own_events_can_be_opened_or_removed(): void
    {
        $stranger = $this->client();

        $this->actingAs($stranger)->post(route('events.select', $this->wedding->id))->assertNotFound();
        $this->delete(route('events.destroy', $this->wedding))->assertForbidden();
    }

    public function test_an_event_with_a_paid_package_cannot_be_removed(): void
    {
        $this->wedding->update(['plus_at' => now()]);

        $this->actingAs($this->client)->delete(route('events.destroy', $this->wedding))->assertSessionHasErrors('event');
        $this->assertModelExists($this->wedding);

        $this->wedding->update(['plus_at' => null]);
        $this->delete(route('events.destroy', $this->wedding))->assertSessionHasNoErrors();
        $this->assertModelMissing($this->wedding);
    }
}
