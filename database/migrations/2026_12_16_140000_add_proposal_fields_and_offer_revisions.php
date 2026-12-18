<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the provider proposes on top of the client's request; the request itself is never changed.
        Schema::table('offers', function (Blueprint $table) {
            $table->json('items')->nullable()->after('price');
            $table->date('event_date')->nullable()->after('message');
            $table->string('guest_count', 50)->nullable()->after('event_date');
            $table->string('location', 150)->nullable()->after('guest_count');
        });

        // One row per time the offer was sent, so the price history is never overwritten.
        Schema::create('offer_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->unsignedInteger('price');
            $table->json('items')->nullable();
            $table->json('includes')->nullable();
            $table->text('message')->nullable();
            $table->date('valid_until');
            $table->date('event_date')->nullable();
            $table->string('guest_count', 50)->nullable();
            $table->string('location', 150)->nullable();
            $table->timestamps();

            $table->unique(['offer_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_revisions');
        Schema::table('offers', function (Blueprint $table) {
            $table->dropColumn(['items', 'event_date', 'guest_count', 'location']);
        });
    }
};
