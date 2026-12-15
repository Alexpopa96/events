<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class StaffClientPagesTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_PAGES = [
        '/anunturi',
        '/anunturi/harta',
        '/furnizori',
        '/categorii',
        '/abonamente',
        '/cereri-de-oferta',
        '/contul-meu/notificari',
    ];

    public function test_staff_are_sent_back_from_client_pages(): void
    {
        $staff = User::factory()->create(['status' => true]);
        $staff->givePermissionTo(Permission::firstOrCreate(['name' => 'view administration', 'guard_name' => 'web']));

        foreach (self::CLIENT_PAGES as $page) {
            $this->actingAs($staff)->get($page)->assertRedirect(route('home'));
        }

        $this->actingAs($staff)->post('/contul-meu/notificari/citite')->assertForbidden();
    }

    public function test_other_accounts_still_reach_public_pages(): void
    {
        $this->get('/anunturi')->assertOk();
        $this->actingAs(User::factory()->create(['status' => true]))->get('/anunturi')->assertOk();
    }
}
