<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationLinkTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_link_saved_with_another_address_opens_on_the_current_site(): void
    {
        $user = User::factory()->create(['status' => true]);
        $notification = $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'test',
            'data' => ['url' => 'http://localhost/contul-meu/cererile-mele/32#oferte'],
        ]);

        $response = $this->actingAs($user)->post(route('notifications.read', $notification->id));

        $this->assertStringEndsWith('/contul-meu/cererile-mele/32#oferte', $response->headers->get('Location'));
        $this->assertNotNull($notification->fresh()->read_at);
    }
}
