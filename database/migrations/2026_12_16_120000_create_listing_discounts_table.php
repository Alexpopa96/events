<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listing_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_profile_id')->constrained()->cascadeOnDelete();
            // 'percent', 'price' (a special price) or 'bonus' (something extra for free).
            $table->string('type', 20);
            $table->unsignedTinyInteger('percent')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->string('bonus', 80)->nullable();
            // ISO weekdays (1 = Monday) of the event; null means any day.
            $table->json('weekdays')->nullable();
            // Event dates the discount covers; yearly ones only compare month and day.
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('repeats_yearly')->default(false);
            $table->date('book_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('listing_discount_listing', function (Blueprint $table) {
            $table->foreignId('listing_discount_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->primary(['listing_discount_id', 'listing_id'], 'listing_discount_listing_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_discount_listing');
        Schema::dropIfExists('listing_discounts');
    }
};
