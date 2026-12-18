<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('availability_blocks', function (Blueprint $table) {
            $table->foreignId('listing_id')->nullable()->after('provider_profile_id')->constrained()->cascadeOnDelete();
            // Added before the unique index goes: the provider foreign key needs an index of its own.
            $table->index(['provider_profile_id', 'date'], 'availability_blocks_provider_date_index');
        });

        Schema::table('availability_blocks', function (Blueprint $table) {
            $table->dropUnique(['provider_profile_id', 'date']);
            $table->unique(['listing_id', 'date']);
        });

        $this->splitByListing();
    }

    public function down(): void
    {
        // Back to one block per provider per day.
        $keep = DB::table('availability_blocks')->selectRaw('min(id) as id')->groupBy('provider_profile_id', 'date')->pluck('id');
        DB::table('availability_blocks')->whereNotIn('id', $keep)->delete();

        Schema::table('availability_blocks', function (Blueprint $table) {
            $table->unique(['provider_profile_id', 'date']);
        });

        Schema::table('availability_blocks', function (Blueprint $table) {
            $table->dropForeign(['listing_id']);
            $table->dropUnique(['listing_id', 'date']);
            $table->dropColumn('listing_id');
            $table->dropIndex('availability_blocks_provider_date_index');
        });
    }

    /**
     * A day blocked for the whole provider becomes a block on each of their listings; a booking goes to
     * the listing of the accepted offer. Blocks of providers without listings are left untouched.
     */
    private function splitByListing(): void
    {
        foreach (DB::table('availability_blocks')->whereNull('listing_id')->get() as $block) {
            $offerListing = $block->offer_id ? DB::table('offers')->where('id', $block->offer_id)->value('listing_id') : null;

            $listingIds = $offerListing
                ? collect([$offerListing])
                : DB::table('listings')->where('provider_profile_id', $block->provider_profile_id)->pluck('id');

            if ($listingIds->isEmpty()) {
                continue;
            }

            $row = (array) $block;
            unset($row['id']);

            DB::table('availability_blocks')->insert($listingIds->map(fn ($id) => [...$row, 'listing_id' => $id])->all());
            DB::table('availability_blocks')->where('id', $block->id)->delete();
        }
    }
};
