<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_events', fn (Blueprint $table) => $table->string('name', 60)->nullable());
        // No foreign key: whether the client may still open it is checked every time it is read.
        Schema::table('users', fn (Blueprint $table) => $table->unsignedBigInteger('current_client_event_id')->nullable());
        Schema::table('quote_requests', fn (Blueprint $table) => $table->foreignId('client_event_id')->nullable()->constrained()->nullOnDelete());

        // Until now a client had one event: the shared one if they joined, otherwise their latest.
        $events = DB::table('client_events')->orderBy('id')->pluck('id', 'user_id')->all();

        foreach (DB::table('event_members')->whereNotNull('accepted_at')->whereNotNull('user_id')->orderBy('accepted_at')->get() as $member) {
            $events[$member->user_id] = $member->client_event_id;
        }

        foreach ($events as $userId => $eventId) {
            DB::table('users')->where('id', $userId)->update(['current_client_event_id' => $eventId]);
            DB::table('quote_requests')->where('user_id', $userId)->update(['client_event_id' => $eventId]);
        }
    }

    public function down(): void
    {
        Schema::table('quote_requests', fn (Blueprint $table) => $table->dropConstrainedForeignId('client_event_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('current_client_event_id'));
        Schema::table('client_events', fn (Blueprint $table) => $table->dropColumn('name'));
    }
};
