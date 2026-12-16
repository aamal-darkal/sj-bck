<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The extra fields a provider asks the tourist for when booking a service, and the snapshot of the
     * tourist's answers kept in each booking (key, label, type and value as they were when it was made).
     */
    public function up(): void
    {
        Schema::table('service_booking_configs', function (Blueprint $table) {
            $table->json('booking_fields')->nullable()->after('response_schema');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->json('answers')->nullable()->after('persons');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('answers');
        });

        Schema::table('service_booking_configs', function (Blueprint $table) {
            $table->dropColumn('booking_fields');
        });
    }
};
