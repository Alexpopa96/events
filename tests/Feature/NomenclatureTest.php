<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EventType;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use App\Support\EventTypes;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NomenclatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $this->admin = $this->user('admin');
    }

    private function user(string $role): User
    {
        $user = User::factory()->create(['status' => true]);
        $user->assignRole($role);

        return $user;
    }

    public function test_only_staff_with_the_permission_see_the_page(): void
    {
        $this->actingAs($this->user('furnizor'))->get(route('administration.nomenclatures.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('administration.nomenclatures.index'))->assertOk();
    }

    public function test_the_admin_manages_categories_and_the_slug_is_stable(): void
    {
        $this->actingAs($this->admin)
            ->post(route('administration.nomenclatures.categories.store'), ['name' => 'Artificii', 'is_active' => true])
            ->assertSessionHasNoErrors();

        $category = Category::where('slug', 'artificii')->sole();

        $this->put(route('administration.nomenclatures.categories.update', $category), ['name' => 'Focuri de artificii', 'is_active' => false])
            ->assertSessionHasNoErrors();

        $this->assertSame(['Focuri de artificii', 'artificii', false], [$category->fresh()->name, $category->fresh()->slug, $category->fresh()->is_active]);

        $this->post(route('administration.nomenclatures.categories.store'), ['name' => 'Focuri de artificii', 'is_active' => true])
            ->assertSessionHasErrors('name');

        $this->delete(route('administration.nomenclatures.categories.destroy', $category))->assertSessionHasNoErrors();
        $this->assertModelMissing($category);
    }

    public function test_a_used_category_cannot_be_deleted(): void
    {
        $category = Category::create(['name' => 'Fotograf', 'slug' => 'fotograf']);
        $profile = ProviderProfile::create(['user_id' => $this->user('furnizor')->id, 'company_name' => 'Foto SRL', 'slug' => 'foto-srl', 'status' => 'active']);
        Listing::create(['provider_profile_id' => $profile->id, 'category_id' => $category->id, 'title' => 'Foto', 'slug' => 'foto', 'price_type' => 'on_request']);

        $this->actingAs($this->admin)->delete(route('administration.nomenclatures.categories.destroy', $category))->assertStatus(409);
        $this->assertModelExists($category);
    }

    public function test_the_admin_manages_event_types(): void
    {
        $this->actingAs($this->admin)
            ->post(route('administration.nomenclatures.event-types.store'), ['name' => 'Majorat', 'is_active' => true])
            ->assertSessionHasNoErrors();

        $this->assertSame(['majorat', 'altul'], array_slice(EventTypes::values(), -2));

        $wedding = EventType::where('value', 'nunta')->sole();

        $this->put(route('administration.nomenclatures.event-types.update', $wedding), ['name' => 'Nunți', 'is_active' => false])
            ->assertSessionHasNoErrors();

        $this->assertNotContains('nunta', EventTypes::values());
        $this->delete(route('administration.nomenclatures.event-types.destroy', $wedding))->assertStatus(409);

        $added = EventType::where('value', 'majorat')->sole();
        $this->delete(route('administration.nomenclatures.event-types.destroy', $added))->assertSessionHasNoErrors();
        $this->assertModelMissing($added);
    }
}
