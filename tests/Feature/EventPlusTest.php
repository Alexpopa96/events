<?php

namespace Tests\Feature;

use App\Models\ClientEvent;
use App\Models\EventGuest;
use App\Models\EventPhoto;
use App\Models\Invoice;
use App\Models\PlusOrder;
use App\Models\User;
use App\Notifications\NewPlusOrder;
use App\Notifications\PlusOrderDecided;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventPlusTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    private User $admin;

    private ClientEvent $event;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Storage::fake('local');
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $this->client = User::factory()->create(['status' => true]);
        $this->client->assignRole('client');
        $this->admin = User::factory()->create(['status' => true]);
        $this->admin->assignRole('admin');
        $this->event = ClientEvent::create(['user_id' => $this->client->id, 'event_type' => 'nunta']);
    }

    private function unlock(): void
    {
        $this->event->update(['plus_at' => now()]);
    }

    public function test_the_package_is_locked_until_the_transfer_is_confirmed(): void
    {
        $this->actingAs($this->client)->get(route('planning.tables'))->assertForbidden();
        $this->get(route('planning.export.excel'))->assertForbidden();

        $this->post(route('planning.plus.buy'))->assertSessionHasNoErrors();
        $this->post(route('planning.plus.buy'));
        $order = PlusOrder::sole();
        $this->assertSame('pending', $order->status);
        $this->assertNull($this->event->fresh()->plus_at);
        Notification::assertSentToTimes($this->admin, NewPlusOrder::class, 1);

        $this->post(route('administration.plus-orders.confirm', $order))->assertForbidden();
        $this->actingAs($this->admin)->get(route('administration.subscriptions.index'))
            ->assertInertia(fn (Assert $page) => $page->has('plusOrders', 1));
        $this->post(route('administration.plus-orders.confirm', $order))->assertSessionHasNoErrors();
        $this->post(route('administration.plus-orders.confirm', $order))->assertStatus(422);

        $this->assertNotNull($this->event->fresh()->plus_at);
        $invoice = Invoice::sole();
        $this->assertSame($this->client->id, $invoice->user_id);
        $this->assertEquals(149, $invoice->amount);
        Notification::assertSentTo($this->client, PlusOrderDecided::class);
        $this->get(route('administration.invoices.index'))->assertOk();
        $this->get(route('administration.invoices.show', $invoice))->assertOk()->assertSee($this->client->name);

        $this->actingAs($this->client->fresh())->get(route('planning.plus.invoice'))->assertOk();
        $this->get(route('planning.tables'))->assertOk();
    }

    public function test_tables_take_no_more_guests_than_seats(): void
    {
        $this->unlock();
        $this->actingAs($this->client)->post(route('planning.tables.store'), ['name' => 'Masa', 'seats' => 4, 'count' => 2])->assertSessionHasNoErrors();
        $table = $this->event->tables()->first();
        $family = $this->event->guests()->create(['name' => 'Pop', 'party_size' => 3]);
        $couple = $this->event->guests()->create(['name' => 'Ion', 'party_size' => 2]);

        $this->patch(route('planning.tables.seat', $family), ['table_id' => $table->id])->assertSessionHasNoErrors();
        $this->patch(route('planning.tables.seat', $couple), ['table_id' => $table->id])->assertSessionHasErrors('table_id');

        $family->refresh()->answer(EventGuest::NO);
        $this->assertNull($family->fresh()->event_table_id);
    }

    public function test_guests_choose_menus_and_the_list_exports(): void
    {
        $this->unlock();
        $this->actingAs($this->client)->put(route('planning.menu.options'), ['options' => ['Normal', 'Vegetarian']])->assertSessionHasNoErrors();
        $this->assertSame(['Vegetarian'], $this->event->fresh()->menu_options);
        $guest = $this->event->guests()->create(['name' => '=Pop', 'party_size' => 2]);
        auth()->logout();

        $this->post(route('invitation.respond', $guest->token), ['status' => 'yes', 'attending' => 2, 'menu' => ['Vegetarian' => 3]])
            ->assertSessionHasErrors('menu');
        $this->assertSame('pending', $guest->fresh()->status);
        $this->post(route('invitation.respond', $guest->token), ['status' => 'yes', 'attending' => 2, 'menu' => ['Vegetarian' => 1, 'Altceva' => 5]])
            ->assertSessionHasNoErrors();
        $this->assertSame(['Vegetarian' => 1], $guest->fresh()->menu);

        $this->actingAs($this->client->fresh())->get(route('planning.menu'))
            ->assertInertia(fn (Assert $page) => $page->where('totals.0.name', 'Normal')->where('totals.0.count', 1)->where('totals.1.count', 1));
        $this->get(route('planning.export.excel'))->assertOk()->assertDownload('invitati.xlsx');
        $this->get(route('planning.export.pdf'))->assertOk()->assertDownload('invitati.pdf');
    }

    public function test_guests_add_photos_to_the_album_without_an_account(): void
    {
        $this->unlock();
        $this->actingAs($this->client)->get(route('planning.album'))->assertOk();
        $token = $this->event->fresh()->album_token;
        auth()->logout();

        $this->post(route('album.store', $token), ['photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo');
        $this->post(route('album.store', $token), ['photo' => UploadedFile::fake()->image('a.jpg', 3000, 2000), 'name' => 'Ion'])->assertSessionHasNoErrors();

        $photo = EventPhoto::sole();
        Storage::disk('local')->assertExists([$photo->path, $photo->thumb_path]);
        $this->assertSame(2560, getimagesizefromstring(Storage::disk('local')->get($photo->path))[0]);
        $this->get(route('album.photo', [$token, $photo]))->assertOk();

        $this->event->update(['album_shared' => false]);
        $this->get(route('album.photo', [$token, $photo]))->assertNotFound();

        $this->actingAs($this->client->fresh())->get(route('planning.album.download'))->assertOk()->assertDownload('album-eveniment.zip');
        $this->delete(route('planning.album.destroy', $photo))->assertRedirect();
        Storage::disk('local')->assertMissing($photo->path);

        $this->post(route('planning.album.reset'));
        auth()->logout();
        $this->get(route('album.show', $token))->assertNotFound();
    }
}
