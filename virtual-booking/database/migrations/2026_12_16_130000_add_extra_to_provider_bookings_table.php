<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The extra fields a provider asks the tourist for (room type, visit reason...), as the platform sent them.
     */
    public function up(): void
    {
        Schema::table('provider_bookings', function (Blueprint $table) {
            $table->json('extra')->nullable()->after('persons');
        });
    }

    public function down(): void
    {
        Schema::table('provider_bookings', function (Blueprint $table) {
            $table->dropColumn('extra');
        });
    }
};
