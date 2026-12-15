<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Added here too, so deploying does not require re-running the permission seeder.
        $permission = Permission::firstOrCreate(
            ['name' => 'manage platform settings', 'guard_name' => 'web'],
            ['group' => 'settings', 'parent' => 'administration'],
        );

        Role::where('name', 'admin')->first()?->givePermissionTo($permission);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Permission::where('name', 'manage platform settings')->first()?->delete();
    }
};
