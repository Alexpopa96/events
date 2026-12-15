<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The counties a listing serves besides its home county (listings.county_id).
     */
    public function up(): void
    {
        Schema::create('listing_county', function (Blueprint $table) {
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $table->foreignId('county_id')->constrained()->cascadeOnDelete();

            $table->primary(['listing_id', 'county_id']);
            // Looked up from the county side: "which listings serve this county".
            $table->index('county_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_county');
    }
};
