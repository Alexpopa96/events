<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\ProviderProfile;
use App\Models\User;
use Database\Seeders\PermmisionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ListingPhotosOnCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_photos_sent_with_a_new_listing_are_stored_and_the_first_is_the_cover(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(PermmisionSeeder::class);
        Storage::fake('public');

        $provider = User::factory()->create(['status' => true]);
        $provider->assignRole('furnizor');
        ProviderProfile::create(['user_id' => $provider->id, 'company_name' => 'Foto SRL', 'slug' => 'foto-srl', 'status' => 'active']);

        $this->actingAs($provider)->post(route('provider.listings.store'), [
            'title' => 'Foto',
            'category_id' => Category::create(['name' => 'Fotograf', 'slug' => 'fotograf'])->id,
            'price_type' => 'on_request',
            'deposit_type' => 'none',
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertSessionHasNoErrors();

        $media = Listing::sole()->media()->orderBy('position')->get();

        $this->assertSame([true, false], $media->pluck('is_cover')->map(fn ($cover) => (bool) $cover)->all());
        Storage::disk('public')->assertExists($media[0]->path);
    }
}
