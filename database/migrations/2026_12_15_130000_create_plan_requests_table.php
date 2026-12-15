<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A provider's request to start a paid plan, paid for by bank transfer: staff confirm the
     * payment and the plan starts then.
     */
    public function up(): void
    {
        Schema::create('plan_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            // What the plan cost when it was asked for, so a later price change doesn't alter the transfer.
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('RON');
            // Quoted in the transfer, so staff can match the payment: ABO-00012.
            $table->string('reference')->nullable()->unique();
            $table->enum('status', ['pending', 'confirmed', 'rejected', 'canceled'])->default('pending');
            $table->text('note')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['provider_profile_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_requests');
    }
};
