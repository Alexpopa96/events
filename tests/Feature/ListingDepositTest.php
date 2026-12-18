<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ListingDepositTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('furnizor')->givePermissionTo(Permission::findOrCreate('view provider dashboard'));

        $this->user = User::factory()->create(['email_verified_at' => now()]);
        $this->user->assignRole('furnizor');

        ProviderProfile::create([
            'user_id' => $this->user->id,
            'company_name' => 'Foto Studio',
            'slug' => 'foto-studio',
            'status' => 'active',
        ]);

        $this->category = Category::create(['name' => 'Fotografi', 'slug' => 'fotografi', 'is_active' => true]);
    }

    private function create(array $deposit): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->user)->post(route('provider.listings.store'), $deposit + [
            'title' => 'Foto nunta',
            'category_id' => $this->category->id,
            'price_type' => 'on_request',
        ]);
    }

    public function test_the_provider_must_say_whether_they_ask_for_an_advance(): void
    {
        $this->create([])->assertSessionHasErrors('deposit_type');
        $this->create(['deposit_type' => 'percent'])->assertSessionHasErrors('deposit_value');
        $this->create(['deposit_type' => 'percent', 'deposit_value' => 101])->assertSessionHasErrors('deposit_value');

        $this->assertSame(0, Listing::count());
    }

    public function test_a_percentage_or_a_sum_is_saved(): void
    {
        $this->create(['deposit_type' => 'percent', 'deposit_value' => 30])->assertSessionHasNoErrors();
        $this->create(['deposit_type' => 'fixed', 'deposit_value' => 500])->assertSessionHasNoErrors();

        $this->assertSame([['percent', 30.0], ['fixed', 500.0]], Listing::orderBy('id')->get()
            ->map(fn (Listing $listing) => [$listing->deposit_type, $listing->deposit_value])->all());
    }

    public function test_no_advance_drops_a_leftover_value(): void
    {
        $this->create(['deposit_type' => 'none', 'deposit_value' => 30])->assertSessionHasNoErrors();

        $this->assertNull(Listing::sole()->deposit_value);
    }
}
