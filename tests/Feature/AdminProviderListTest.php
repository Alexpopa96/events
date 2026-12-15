<?php

namespace Tests\Feature;

use App\Models\County;
use App\Models\Locality;
use App\Models\ProviderProfile;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminProviderListTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_filters_by_county_and_sorts_by_name(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);

        $admin = User::factory()->create(['status' => true]);
        $admin->assignRole('admin');

        foreach ([['Beta', 'Cluj', 'pending'], ['Alfa', 'Cluj', 'active'], ['Gama', 'Iași', 'active']] as $i => [$name, $countyName, $status]) {
            $county = County::firstOrCreate(['name' => $countyName]);

            ProviderProfile::create([
                'user_id' => User::factory()->create()->id,
                'company_name' => $name,
                'cui' => "1000000{$i}",
                'slug' => strtolower($name),
                'county_id' => $county->id,
                'locality_id' => Locality::firstOrCreate(['county_id' => $county->id, 'name' => $countyName])->id,
                'status' => $status,
            ]);
        }

        $this->actingAs($admin)
            ->get(route('administration.providers.index', ['county' => County::where('name', 'Cluj')->value('id'), 'sort' => 'name']))
            ->assertInertia(fn ($page) => $page
                ->where('providers.data.0.company_name', 'Alfa')
                ->has('providers.data', 2)
                ->has('counties', 2)
                ->where('counts.all', 2)
                ->where('counts.pending', 1)
                ->where('totals.all', 3));
    }
}
