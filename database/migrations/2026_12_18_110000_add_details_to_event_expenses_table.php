<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_expenses', function (Blueprint $table) {
            $table->string('category', 30)->nullable()->after('title');
            $table->string('vendor', 120)->nullable()->after('category');
            $table->date('due_date')->nullable()->after('paid_amount');
            $table->text('notes')->nullable()->after('due_date');
        });
    }

    public function down(): void
    {
        Schema::table('event_expenses', fn (Blueprint $table) => $table->dropColumn(['category', 'vendor', 'due_date', 'notes']));
    }
};
