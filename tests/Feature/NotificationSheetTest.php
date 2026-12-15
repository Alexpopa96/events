<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationSheetTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_phone_panel_gets_the_latest_notifications_as_json(): void
    {
        $user = User::factory()->create(['status' => true]);
        $user->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'test',
            'data' => ['title' => 'Salut'],
        ]);

        $this->actingAs($user)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Salut')
            ->assertJsonPath('data.0.read', false);
    }
}
