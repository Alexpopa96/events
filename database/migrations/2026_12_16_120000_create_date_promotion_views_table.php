<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('date_promotion_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('date_promotion_id')->constrained()->cascadeOnDelete();
            // A keyed hash of the account or the IP address, never the value itself.
            $table->string('visitor', 64);
            $table->unsignedInteger('impressions')->default(0);
            $table->timestamp('contacted_at')->nullable();

            $table->unique(['date_promotion_id', 'visitor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('date_promotion_views');
    }
};
