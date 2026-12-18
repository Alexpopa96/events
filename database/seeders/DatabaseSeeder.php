<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(PermmisionSeeder::class);
        $this->call(InvoiceSettingsSeeder::class);
        $this->call(UserSeeder::class);
        $this->call(CategorySeeder::class);
        $this->call(SubscriptionPlanSeeder::class);
        $this->call(LocalitySeeder::class);
        $this->call(DemoProviderSeeder::class);
        $this->call(ProviderCatalogSeeder::class);
        $this->call(CategoriesAcrossCountiesSeeder::class);
        $this->call(DemoAccountsSeeder::class);
        $this->call(ListingEventTypesSeeder::class);
    }
}
