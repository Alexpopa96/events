<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailCode;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class VerifiedEmailRequiredTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_client_is_sent_to_the_code_screen(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        Notification::fake();

        $user = User::factory()->unverified()->create(['status' => true]);
        $user->assignRole('client');

        $this->actingAs($user)->get('/cere-oferta')->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->post('/cere-oferta')->assertRedirect(route('verification.notice'));

        // One code, not one per blocked click.
        Notification::assertSentToTimes($user, VerifyEmailCode::class, 1);
    }

    public function test_verified_client_is_not_stopped(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $user = User::factory()->create(['status' => true]);
        $user->assignRole('client');

        $this->actingAs($user)->get('/cere-oferta')->assertOk();
    }
}
