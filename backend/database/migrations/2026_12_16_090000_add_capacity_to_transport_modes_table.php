<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULT_CAPACITY = 4;

    private const CAPACITIES = [
        'سيارة خاصة' => 4,
        'تكسي' => 4,
        'باص نقل عام (بولمان)' => 50,
        'سيارة مستأجرة' => 4,
    ];

    /**
     * The number of passengers one vehicle of the mode carries, and (on MySQL) a database-level limit on it.
     * The price per km becomes the price per vehicle. The bus price is raised to a whole-vehicle price
     * only while it still has the old seeded value.
     */
    public function up(): void
    {
        Schema::table('transport_modes', function (Blueprint $table) {
            $table->unsignedSmallInteger('capacity')->default(self::DEFAULT_CAPACITY)->after('price_per_km');
        });

        foreach (self::CAPACITIES as $name => $capacity) {
            DB::table('transport_modes')->where('name', $name)->update(['capacity' => $capacity]);
        }

        DB::table('transport_modes')->where('name', 'باص نقل عام (بولمان)')->where('price_per_km', 0.03)->update(['price_per_km' => 0.60]);

        if ($this->supportsCheckConstraints()) {
            DB::statement('ALTER TABLE transport_modes ADD CONSTRAINT transport_modes_capacity_check CHECK (capacity >= 1)');
        }
    }

    public function down(): void
    {
        if ($this->supportsCheckConstraints()) {
            DB::statement('ALTER TABLE transport_modes DROP CHECK transport_modes_capacity_check');
        }

        Schema::table('transport_modes', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });
    }

    private function supportsCheckConstraints(): bool
    {
        return in_array(DB::getDriverName(), ['mysql', 'mariadb'], true);
    }
};
