<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ties a booking to its plan directly (a chosen-entity booking has no plan item). Bookings of plan items
     * get their item's plan; every other existing booking stays unlinked.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('plan_item_id')->constrained()->nullOnDelete();
        });

        DB::table('bookings')
            ->whereNotNull('plan_item_id')
            ->update(['plan_id' => DB::table('plan_items')->select('plan_id')->whereColumn('plan_items.id', 'bookings.plan_item_id')]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
        });
    }
};
