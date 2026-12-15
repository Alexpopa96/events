<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A plan keeps one identity and may carry a second, yearly price. What a provider pays for is a
     * period: it is kept on the subscription and on the request that started it.
     */
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            // Null when the plan is not sold by the year.
            $table->decimal('yearly_price', 10, 2)->nullable()->after('price');
        });

        Schema::table('provider_subscriptions', function (Blueprint $table) {
            $table->string('billing_period', 10)->default('monthly')->after('status');
        });

        Schema::table('plan_requests', function (Blueprint $table) {
            $table->string('billing_period', 10)->default('monthly')->after('currency');
        });

        // Two months free on the built-in paid plans, as a starting point staff can change.
        DB::table('subscription_plans')->where('slug', 'standard')->update(['yearly_price' => 990]);
        DB::table('subscription_plans')->where('slug', 'premium')->update(['yearly_price' => 2490]);

        // A plan set up the old way, as a yearly plan, already ran for a year.
        DB::table('provider_subscriptions')
            ->whereIn('subscription_plan_id', DB::table('subscription_plans')->where('billing_period', 'yearly')->select('id'))
            ->update(['billing_period' => 'yearly']);
    }

    public function down(): void
    {
        Schema::table('plan_requests', fn (Blueprint $table) => $table->dropColumn('billing_period'));
        Schema::table('provider_subscriptions', fn (Blueprint $table) => $table->dropColumn('billing_period'));
        Schema::table('subscription_plans', fn (Blueprint $table) => $table->dropColumn('yearly_price'));
    }
};
