<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_profiles', function (Blueprint $table) {
            $table->boolean('promotion_reminders')->default(true);
            $table->timestamp('promotion_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('provider_profiles', fn (Blueprint $table) => $table->dropColumn(['promotion_reminders', 'promotion_reminded_at']));
    }
};
