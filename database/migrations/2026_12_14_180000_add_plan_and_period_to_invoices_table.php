<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('plan_name')->nullable()->after('parties');
            $table->timestamp('period_start')->nullable()->after('plan_name');
            $table->timestamp('period_end')->nullable()->after('period_start');
        });

        // Invoices issued earlier take what their subscription says now.
        DB::table('invoices')
            ->join('provider_subscriptions', 'provider_subscriptions.id', '=', 'invoices.provider_subscription_id')
            ->join('subscription_plans', 'subscription_plans.id', '=', 'provider_subscriptions.subscription_plan_id')
            ->select('invoices.id', 'subscription_plans.name', 'provider_subscriptions.starts_at', 'provider_subscriptions.ends_at')
            ->orderBy('invoices.id')
            ->each(fn ($row) => DB::table('invoices')->where('id', $row->id)->update([
                'plan_name' => $row->name,
                'period_start' => $row->starts_at,
                'period_end' => $row->ends_at,
            ]));
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['plan_name', 'period_start', 'period_end']);
        });
    }
};
