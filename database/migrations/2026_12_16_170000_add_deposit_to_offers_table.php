<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['offers', 'offer_revisions'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('deposit_type', 10)->nullable();
                $table->decimal('deposit_value', 10, 2)->nullable();
            });
        }

        // Set by the provider once the money reached them; the platform does not handle the payment.
        Schema::table('offers', fn (Blueprint $table) => $table->timestamp('deposit_paid_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('offers', fn (Blueprint $table) => $table->dropColumn(['deposit_type', 'deposit_value', 'deposit_paid_at']));
        Schema::table('offer_revisions', fn (Blueprint $table) => $table->dropColumn(['deposit_type', 'deposit_value']));
    }
};
