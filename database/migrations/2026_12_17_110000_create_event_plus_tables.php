<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plus_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_event_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('RON');
            $table->string('reference', 20)->nullable()->unique();
            $table->string('status', 10)->default('pending');
            $table->string('note', 500)->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('event_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_event_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedTinyInteger('seats')->default(10);
            $table->timestamps();
        });

        Schema::create('event_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_event_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('thumb_path');
            $table->string('uploader_name', 80)->nullable();
            $table->timestamps();
        });

        Schema::table('client_events', function (Blueprint $table) {
            $table->timestamp('plus_at')->nullable();
            $table->json('menu_options')->nullable();
            $table->string('album_token', 40)->nullable()->unique();
            // Whether the guests see each other's photos, or only send them.
            $table->boolean('album_shared')->default(true);
        });

        Schema::table('event_guests', function (Blueprint $table) {
            $table->foreignId('event_table_id')->nullable()->constrained()->nullOnDelete();
            // Portions per menu option, e.g. {"Vegetarian": 1}.
            $table->json('menu')->nullable();
        });

        // Clients are invoiced too: such an invoice has a user and no provider.
        Schema::table('invoices', function (Blueprint $table) {
            $table->foreignId('provider_profile_id')->nullable()->change();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', fn (Blueprint $table) => $table->dropConstrainedForeignId('user_id'));
        Schema::table('event_guests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_table_id');
            $table->dropColumn('menu');
        });
        Schema::table('client_events', function (Blueprint $table) {
            $table->dropUnique(['album_token']);
            $table->dropColumn(['plus_at', 'menu_options', 'album_token', 'album_shared']);
        });
        Schema::dropIfExists('event_photos');
        Schema::dropIfExists('event_tables');
        Schema::dropIfExists('plus_orders');
    }
};
