<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const BUILT_IN = [
        'nunta' => ['Nuntă', 0],
        'botez' => ['Botez', 1],
        'aniversare' => ['Aniversare', 2],
        'corporate' => ['Corporate', 3],
        'petrecere-privata' => ['Petrecere privată', 4],
        'concert' => ['Concert / Festival', 5],
        // "Altele" stays last, whatever gets added after it.
        'altul' => ['Altele', 1000],
    ];

    /** All event types now live in the table, so the admin can manage them. */
    public function up(): void
    {
        Schema::table('event_types', function (Blueprint $table) {
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
        });

        // Proposals made so far go after the built-in types, in the order they arrived.
        DB::table('event_types')->orderBy('id')->pluck('id')->each(
            fn (int $id, int $index) => DB::table('event_types')->where('id', $id)->update(['position' => 6 + $index])
        );

        foreach (self::BUILT_IN as $value => [$label, $position]) {
            DB::table('event_types')->insertOrIgnore([
                'value' => $value,
                'label' => $label,
                'position' => $position,
                'approval_status' => 'approved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('event_types')->whereIn('value', array_keys(self::BUILT_IN))->delete();

        Schema::table('event_types', function (Blueprint $table) {
            $table->dropColumn(['position', 'is_active']);
        });
    }
};
