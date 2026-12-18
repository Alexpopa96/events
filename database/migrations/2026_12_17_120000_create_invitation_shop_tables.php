<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invitation_designs', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->string('event_type', 50);
            // One of the programmed themes; colours, font and ornament image vary it.
            $table->string('theme', 30);
            $table->decimal('price', 10, 2)->default(0);
            $table->string('description', 500)->nullable();
            $table->json('colors');
            $table->string('font', 40);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('invitation_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_event_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invitation_design_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('RON');
            $table->string('reference', 20)->nullable()->unique();
            $table->string('status', 10)->default('pending');
            $table->string('note', 500)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('client_events', function (Blueprint $table) {
            // The design being worked on; guests see it only once it is paid for.
            $table->foreignId('invitation_design_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invitation_public_token', 40)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('client_events', function (Blueprint $table) {
            $table->dropUnique(['invitation_public_token']);
            $table->dropConstrainedForeignId('invitation_design_id');
            $table->dropColumn('invitation_public_token');
        });
        Schema::dropIfExists('invitation_orders');
        Schema::dropIfExists('invitation_designs');
    }
};
