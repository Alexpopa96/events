<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('approved')->index();
            $table->foreignId('proposed_by_provider_id')->nullable()->constrained('provider_profiles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('proposed_by_provider_id');
            $table->dropColumn('approval_status');
        });
    }
};
