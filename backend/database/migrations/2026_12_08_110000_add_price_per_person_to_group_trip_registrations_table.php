<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CHECK_NAME = 'group_trip_registrations_persons_check';

    /**
     * Each registration keeps the price per person it was made at; existing rows take their trip's current price.
     * On MySQL the persons count is also limited by the database.
     */
    public function up(): void
    {
        Schema::table('group_trip_registrations', function (Blueprint $table) {
            $table->decimal('price_per_person', 10, 2)->nullable()->after('persons');
        });

        DB::table('group_trip_registrations')->update([
            'price_per_person' => DB::raw('(select price from group_trips where group_trips.id = group_trip_registrations.trip_id)'),
        ]);

        Schema::table('group_trip_registrations', function (Blueprint $table) {
            $table->decimal('price_per_person', 10, 2)->nullable(false)->change();
        });

        if ($this->supportsCheckConstraints()) {
            DB::statement('ALTER TABLE group_trip_registrations ADD CONSTRAINT '.self::CHECK_NAME.' CHECK (persons >= 1)');
        }
    }

    public function down(): void
    {
        if ($this->supportsCheckConstraints()) {
            DB::statement('ALTER TABLE group_trip_registrations DROP CHECK '.self::CHECK_NAME);
        }

        Schema::table('group_trip_registrations', function (Blueprint $table) {
            $table->dropColumn('price_per_person');
        });
    }

    private function supportsCheckConstraints(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
