<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CHECKS = [
        'group_trips_capacity_check' => 'capacity >= 1',
        'group_trips_price_check' => 'price >= 0',
        'group_trips_dates_check' => 'end_date >= start_date',
    ];

    /**
     * Cancellation details, a listing index, and (on MySQL) database-level limits on capacity, price and dates.
     * The request classes enforce the same limits on every database.
     */
    public function up(): void
    {
        Schema::table('group_trips', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable()->after('status');
            $table->string('cancellation_reason', 500)->nullable()->after('cancelled_at');
            $table->index(['status', 'start_date']);
        });

        if ($this->supportsCheckConstraints()) {
            foreach (self::CHECKS as $name => $condition) {
                DB::statement("ALTER TABLE group_trips ADD CONSTRAINT {$name} CHECK ({$condition})");
            }
        }
    }

    public function down(): void
    {
        if ($this->supportsCheckConstraints()) {
            foreach (array_keys(self::CHECKS) as $name) {
                DB::statement("ALTER TABLE group_trips DROP CHECK {$name}");
            }
        }

        Schema::table('group_trips', function (Blueprint $table) {
            $table->dropIndex(['status', 'start_date']);
            $table->dropColumn(['cancelled_at', 'cancellation_reason']);
        });
    }

    private function supportsCheckConstraints(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
