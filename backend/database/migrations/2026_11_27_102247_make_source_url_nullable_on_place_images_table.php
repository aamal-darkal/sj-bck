<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The team's own photos have an author and a license but no source page.
     */
    public function up(): void
    {
        Schema::table('place_images', function (Blueprint $table) {
            $table->string('source_url')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('place_images')->whereNull('source_url')->update(['source_url' => '']);

        Schema::table('place_images', function (Blueprint $table) {
            $table->string('source_url')->nullable(false)->change();
        });
    }
};
