<?php

namespace Tests\Feature;

use App\Models\ClientEvent;
use App\Models\EventGuest;
use App\Models\InvitationDesign;
use App\Models\InvitationOrder;
use App\Models\Invoice;
use App\Models\User;
use App\Notifications\InvitationOrderDecided;
use App\Notifications\NewInvitationOrder;
use Database\Seeders\InvitationDesignSeeder;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvitationShopTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $admin;

    private InvitationDesign $design;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('public');
        config(['billing.mode' => 'manual']);
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        $this->seed(InvitationDesignSeeder::class);

        $this->client = User::factory()->create(['status' => true]);
        $this->client->assignRole('client');
        $this->admin = User::factory()->create(['status' => true]);
        $this->admin->assignRole('admin');
        $this->design = InvitationDesign::where('slug', 'trandafir')->sole();
    }

    private function save(array $data = []): void
    {
        $this->actingAs($this->client)
            ->post(route('shop.save', $this->design->slug), $data + ['title' => 'Ana & Mihai', 'venue' => 'Salon'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('my-invitation.show'));

        // A real request loads the user anew; this instance would keep the old, empty `clientEvent`.
        $this->actingAs($this->client->fresh());
    }

    public function test_visitors_browse_but_need_an_account_to_save(): void
    {
        $this->get(route('shop.index', ['tip' => 'botez']))
            ->assertInertia(fn (Assert $page) => $page->component('Invitations/Catalog')->has('designs', 2));
        $this->get(route('shop.show', $this->design->slug))->assertOk();
        $this->post(route('shop.save', $this->design->slug), ['title' => 'x'])->assertRedirect(route('login'));
        $this->get(route('shop.resume', $this->design->slug))->assertRedirect(route('login'));
        $this->assertSame(route('shop.resume', $this->design->slug), session('url.intended'));

        $this->design->update(['is_active' => false]);
        $this->get(route('shop.show', $this->design->slug))->assertNotFound();
    }

    public function test_the_animated_preview_has_its_own_address(): void
    {
        $this->get(route('shop.preview', $this->design->slug))
            ->assertInertia(fn (Assert $page) => $page->component('Invitations/Preview')->where('owned', false));

        $this->design->update(['is_active' => false]);
        $this->get(route('shop.preview', $this->design->slug))->assertNotFound();
        $this->actingAs($this->admin)->get(route('shop.preview', $this->design->slug))->assertOk();
    }

    public function test_the_invitation_reaches_guests_once_the_transfer_is_confirmed(): void
    {
        $this->save(['photo' => UploadedFile::fake()->image('noi.jpg', 800, 600)]);

        $event = ClientEvent::where('user_id', $this->client->id)->sole();
        Storage::disk('public')->assertExists($event->invitation['photo']);
        $this->get(route('my-invitation.show'))
            ->assertInertia(fn (Assert $page) => $page->where('owned', false)->where('link', null));

        $this->post(route('my-invitation.order'));
        $this->post(route('my-invitation.order'));
        $order = InvitationOrder::sole();
        $this->assertSame('pending', $order->status);
        Notification::assertSentToTimes($this->admin, NewInvitationOrder::class, 1);

        $this->post(route('administration.invitation-shop.confirm', $order))->assertForbidden();
        $this->actingAs($this->admin)->get(route('administration.invitation-shop.index'))
            ->assertInertia(fn (Assert $page) => $page->has('orders', 1)->has('designs', 6));
        $this->post(route('administration.invitation-shop.confirm', $order))->assertSessionHasNoErrors();
        $this->post(route('administration.invitation-shop.confirm', $order))->assertStatus(422);

        $this->assertEquals(149, Invoice::sole()->amount);
        Notification::assertSentTo($this->client, InvitationOrderDecided::class);

        $this->actingAs($this->client->fresh())->get(route('my-invitation.show'))
            ->assertInertia(fn (Assert $page) => $page->where('owned', true)->whereNot('link', null));
        $this->get(route('my-invitation.invoice'))->assertOk();
        $this->get(route('planning.plus.invoice'))->assertNotFound();

        $token = $event->fresh()->invitation_public_token;
        auth()->logout();
        $this->get(route('invitation.public', $token))->assertOk();
        $response = $this->post(route('invitation.public.respond', $token), ['name' => 'Familia Pop', 'status' => 'yes', 'attending' => 3]);

        $guest = EventGuest::sole();
        $response->assertRedirect(route('invitation.show', $guest->token));
        $this->assertSame(3, $guest->attending);
        $this->get(route('invitation.show', $guest->token))
            ->assertInertia(fn (Assert $page) => $page->where('design.slug', 'trandafir'));
    }

    public function test_trying_another_design_keeps_the_paid_one_for_guests(): void
    {
        $this->save();
        $this->post(route('my-invitation.order'));
        InvitationOrder::sole()->confirm($this->admin);

        $other = InvitationDesign::where('slug', 'seara-de-gala')->sole();
        $this->post(route('shop.save', $other->slug), ['title' => 'Ana & Mihai']);

        $event = ClientEvent::sole();
        $this->assertSame($other->id, $event->invitation_design_id);
        $this->assertSame($this->design->id, $event->activeDesign()->id);
    }

    public function test_names_and_places_make_the_invitation(): void
    {
        $this->save([
            'title' => null,
            'venue' => null,
            'names' => ['Ana', 'Mihai'],
            'godparents' => 'Elena și Victor',
            'date' => today()->addYear()->toDateString(),
            'locations' => [
                ['kind' => 'religious', 'name' => 'Biserica', 'address' => null, 'time' => '16:00'],
                ['kind' => 'party', 'name' => 'Restaurant', 'address' => 'Str. Teilor 1', 'time' => '19:00', 'lat' => '45.657975', 'lng' => '25.601198'],
            ],
        ]);

        $event = ClientEvent::sole();
        $this->assertSame('Ana & Mihai', $event->invitation['title']);
        $this->assertCount(2, $event->invitation['locations']);
        $this->assertSame('religious', $event->invitation['locations'][0]['kind']);
        $this->assertSame('Restaurant', $event->invitation['venue']);
        $this->assertSame('16:00', $event->invitation['time']);
        $this->assertEquals(45.657975, $event->invitation['locations'][1]['lat']);
        $this->assertSame('day', $event->date_precision);
        $this->get(route('planning.guests'))->assertInertia(fn (Assert $page) => $page->where('editorUrl', route('shop.show', $this->design->slug)));

        $this->post(route('shop.save', $this->design->slug), ['names' => [null, null]])->assertSessionHasErrors('title');
    }

    public function test_the_short_editor_keeps_the_photo(): void
    {
        $this->save(['photo' => UploadedFile::fake()->image('noi.jpg'), 'hosts' => 'Părinții']);
        $this->put(route('planning.invitation'), ['title' => 'Alt titlu'])->assertSessionHasNoErrors();

        $invitation = ClientEvent::sole()->invitation;
        $this->assertSame('Alt titlu', $invitation['title']);
        $this->assertSame('Părinții', $invitation['hosts']);
        $this->assertNotNull($invitation['photo']);
    }

    public function test_staff_manage_designs_but_cannot_delete_ordered_ones(): void
    {
        $data = [
            'name' => 'Model nou', 'event_type' => 'nunta', 'theme' => 'minimal', 'font' => 'Outfit', 'price' => 59,
            'colors' => ['background' => '#ffffff', 'ink' => '#000000', 'accent' => '#ff0000'], 'is_active' => 1, 'position' => 9,
        ];

        $this->actingAs($this->client)->post(route('administration.invitation-shop.store'), $data)->assertForbidden();
        $this->actingAs($this->admin)->post(route('administration.invitation-shop.store'), $data)->assertSessionHasNoErrors();
        $created = InvitationDesign::where('slug', 'model-nou')->sole();
        $this->put(route('administration.invitation-shop.update', $created), ['price' => 79] + $data)->assertSessionHasNoErrors();
        $this->assertEquals(79, $created->fresh()->price);
        $this->delete(route('administration.invitation-shop.destroy', $created))->assertSessionHasNoErrors();

        $this->save();
        $this->post(route('my-invitation.order'));
        $this->actingAs($this->admin)->delete(route('administration.invitation-shop.destroy', $this->design))->assertStatus(422);
    }
}
