<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * A stable key sent with every attempt to create the booking at the provider, so a retried request
     * after a timeout does not create a second booking there.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->uuid('idempotency_key')->nullable()->unique()->after('external_reference');
        });

        DB::table('bookings')->whereNull('idempotency_key')->orderBy('id')->each(function (object $booking): void {
            DB::table('bookings')->where('id', $booking->id)->update(['idempotency_key' => (string) Str::uuid()]);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn('idempotency_key');
        });
    }
};
