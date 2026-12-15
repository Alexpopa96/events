<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->boolean('is_highlighted')->default(false);
        });

        // "Standard" was the plan hard-coded as recommended until now.
        DB::table('subscription_plans')->where('slug', 'standard')->update(['is_highlighted' => true]);
    }

    public function down(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn('is_highlighted');
        });
    }
};
