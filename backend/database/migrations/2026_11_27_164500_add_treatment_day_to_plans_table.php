<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The plan day on which the treatment of a medical trip starts.
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('treatment_day')->nullable()->after('anchor_service_id');
        });

        DB::table('plans')->where('trip_type', 'medical')->whereNotNull('anchor_service_id')->update(['treatment_day' => 1]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('treatment_day');
        });
    }
};
