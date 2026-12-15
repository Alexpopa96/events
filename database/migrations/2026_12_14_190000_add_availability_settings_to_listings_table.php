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
            $table->boolean('shows_availability')->default(false);
            $table->string('availability_note', 300)->nullable();
        });

        // Providers who already use their calendar keep it visible on their listings.
        DB::table('listings')
            ->whereIn('provider_profile_id', DB::table('availability_blocks')->select('provider_profile_id'))
            ->update(['shows_availability' => true]);
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn(['shows_availability', 'availability_note']);
        });
    }
};
