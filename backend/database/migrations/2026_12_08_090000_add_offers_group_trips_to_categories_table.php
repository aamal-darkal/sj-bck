<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The seeded tourism office category, which already publishes group trips.
     */
    private const TOURISM_OFFICE = 'مكتب سياحي';

    /**
     * Flag the categories whose providers may publish group trips; an existing tourism office category gets it here.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->boolean('offers_group_trips')->default(false)->after('name');
        });

        DB::table('categories')
            ->where('name', self::TOURISM_OFFICE)
            ->update(['offers_group_trips' => true]);
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('offers_group_trips');
        });
    }
};
