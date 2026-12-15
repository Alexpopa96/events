<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a client is organising, as answered in the onboarding questionnaire. Every answer is optional.
        Schema::create('client_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event_type')->nullable();
            $table->date('event_date')->nullable();
            // "day" = exact date, "month" = only the month is known (event_date holds its first day).
            $table->string('date_precision', 5)->nullable();
            $table->foreignId('county_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('locality_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_count', 50)->nullable();
            $table->json('category_ids')->nullable();
            $table->string('budget_tier', 20)->nullable();
            $table->string('priority', 20)->nullable();
            $table->string('notify_frequency', 10)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->unsignedTinyInteger('reminded_months')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_events');
    }
};
