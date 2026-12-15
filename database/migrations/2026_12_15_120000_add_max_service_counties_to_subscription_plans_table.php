<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How many counties a listing may serve, its home county included. Null is no limit, which is
     * also what allows serving the whole country.
     */
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->unsignedInteger('max_service_counties')->nullable()->after('max_videos_per_listing');
        });

        // Plans edited since the seeder ran are left alone: only the three built-in ones get a value.
        DB::table('subscription_plans')->where('slug', 'gratuit')->update(['max_service_counties' => 1]);
        DB::table('subscription_plans')->where('slug', 'standard')->update(['max_service_counties' => 5]);
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn('max_service_counties');
        });
    }
};
