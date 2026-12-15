<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing rows stay empty on purpose: freezing them now could store the issuer
        // before anyone has filled in the platform settings.
        Schema::table('invoices', function (Blueprint $table) {
            $table->json('parties')->nullable()->after('vat_rate');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('parties');
        });
    }
};
