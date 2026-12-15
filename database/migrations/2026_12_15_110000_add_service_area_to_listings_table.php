<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->boolean('serves_nationwide')->default(false)->after('locality_id');
        });

        // A listing without a place never shows on a county page or in the sitemap. Registration
        // requires the provider's county, so those listings inherit the provider's location.
        // The locality goes first: it is only copied while the county is still empty, so the pair
        // always comes from the same profile and stays consistent.
        $fromProfile = fn (string $column) => DB::raw(
            "(select provider_profiles.{$column} from provider_profiles where provider_profiles.id = listings.provider_profile_id)"
        );

        DB::table('listings')
            ->whereNull('county_id')
            ->whereNull('locality_id')
            ->update(['locality_id' => $fromProfile('locality_id')]);

        DB::table('listings')
            ->whereNull('county_id')
            ->update(['county_id' => $fromProfile('county_id')]);
    }

    /**
     * The location backfill is not undone: the copied values are indistinguishable from ones the
     * provider chose.
     */
    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('serves_nationwide');
        });
    }
};
