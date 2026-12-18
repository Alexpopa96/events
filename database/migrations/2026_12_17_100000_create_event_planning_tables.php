<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_events', function (Blueprint $table) {
            $table->unsignedInteger('budget_total')->nullable();
            // The event type the checklist was built for; a change rebuilds the untouched tasks.
            $table->string('checklist_type')->nullable();
            $table->json('invitation')->nullable();
        });

        Schema::create('event_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_event_id')->constrained()->cascadeOnDelete();
            // Set on tasks that come from the template; null on the client's own.
            $table->string('key', 50)->nullable();
            $table->string('title');
            $table->string('category_slug')->nullable();
            $table->unsignedTinyInteger('months_before')->nullable();
            $table->date('due_date')->nullable();
            $table->timestamp('done_at')->nullable();
            $table->timestamps();
        });

        Schema::create('event_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_event_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('amount');
            $table->unsignedInteger('paid_amount')->default(0);
            $table->timestamps();
        });

        Schema::create('event_guests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            // Places offered with the invitation, the guest included.
            $table->unsignedTinyInteger('party_size')->default(1);
            $table->string('status', 10)->default('pending');
            $table->unsignedTinyInteger('attending')->nullable();
            $table->string('note', 500)->nullable();
            $table->string('token', 40)->unique();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('event_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_event_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(['client_event_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_members');
        Schema::dropIfExists('event_guests');
        Schema::dropIfExists('event_expenses');
        Schema::dropIfExists('event_tasks');
        Schema::table('client_events', fn (Blueprint $table) => $table->dropColumn(['budget_total', 'checklist_type', 'invitation']));
    }
};
