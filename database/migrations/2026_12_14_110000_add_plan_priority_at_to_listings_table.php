<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            // When the provider last chose this listing as one of those their plan keeps visible.
            $table->timestamp('plan_priority_at')->nullable()->after('hidden_by_plan');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $table) {
            $table->dropColumn('plan_priority_at');
        });
    }
};
