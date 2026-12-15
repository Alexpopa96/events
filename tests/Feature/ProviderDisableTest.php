<?php

namespace Tests\Feature;

use App\Models\ProviderProfile;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProviderDisableTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_provider_closing_the_account_is_disabled_not_deleted_and_can_be_reactivated(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $user = User::factory()->create(['status' => true]);
        $user->assignRole('furnizor');
        $provider = ProviderProfile::create(['user_id' => $user->id, 'company_name' => 'Test SRL', 'slug' => 'test-srl', 'status' => 'active']);
        $invoice = $provider->invoices()->create(['number' => 'T-1', 'amount' => 121]);

        $this->actingAs($user)->delete('/user', ['password' => 'password']);

        $this->assertFalse((bool) $user->fresh()->status);
        $this->assertSame('suspended', $provider->fresh()->status);
        $this->assertNotNull($invoice->fresh());
        $this->assertGuest('web');

        $admin = User::factory()->create(['status' => true]);
        $admin->assignRole('admin');
        $this->actingAs($admin)->post(route('administration.providers.reactivate', $provider));

        $this->assertTrue((bool) $user->fresh()->status);
        $this->assertSame('active', $provider->fresh()->status);
    }
}
